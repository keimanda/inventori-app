<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\StockTransaction;
use App\Services\TelegramAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function index()
    {
        $items = Item::with('category')
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('pos.index', compact('items', 'categories'));
    }

    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1|max:100',
            'items.*.item_id' => 'required|integer|exists:items,id',
            'items.*.quantity' => 'required|integer|min:1|max:9999',
            'payment_method' => 'required|in:tunai,qris,transfer,debit',
            'discount_amount' => 'nullable|integer|min:0',
            'paid_amount' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        // Gabungkan duplikat item_id & urutkan ASC untuk mencegah Database Deadlock
        $cartMap = [];
        foreach ($validated['items'] as $row) {
            $id = (int) $row['item_id'];
            $cartMap[$id] = ($cartMap[$id] ?? 0) + (int) $row['quantity'];
        }
        ksort($cartMap);

        $lowStockTriggered = [];

        try {
            $sale = DB::transaction(function () use ($cartMap, $validated, &$lowStockTriggered) {
                $grossAmount = 0;
                $grossProfit = 0;
                $lineItems = [];

                foreach ($cartMap as $itemId => $qty) {
                    $item = Item::whereKey($itemId)->lockForUpdate()->firstOrFail();

                    if ($item->stock < $qty) {
                        throw new \RuntimeException(
                            "Stok {$item->name} tidak mencukupi (tersedia: {$item->stock} {$item->unit})."
                        );
                    }

                    // Harga dihitung 100% dari database server (anti manipulasi browser)
                    $subtotal = $item->sell_price * $qty;
                    $profit = ($item->sell_price - $item->buy_price) * $qty;

                    $grossAmount += $subtotal;
                    $grossProfit += $profit;

                    $lineItems[] = [
                        'model' => $item,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }

                $discount = (int) ($validated['discount_amount'] ?? 0);
                if ($discount > $grossAmount) {
                    throw new \RuntimeException('Diskon tidak boleh melebihi total belanja.');
                }

                $totalAmount = $grossAmount - $discount;
                $totalProfit = $grossProfit - $discount;

                $paidAmount = $validated['payment_method'] === 'tunai'
                    ? (int) $validated['paid_amount']
                    : $totalAmount;

                if ($paidAmount < $totalAmount) {
                    throw new \RuntimeException(
                        'Uang bayar kurang dari total belanja (Rp ' . number_format($totalAmount, 0, ',', '.') . ').'
                    );
                }

                $invoice = 'INV-' . now()->format('Ymd-His') . '-' . strtoupper(Str::random(4));

                $sale = PosSale::create([
                    'invoice_number' => $invoice,
                    'user_id' => auth()->id(),
                    'total_amount' => $totalAmount,
                    'discount_amount' => $discount,
                    'total_profit' => $totalProfit,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $paidAmount - $totalAmount,
                    'payment_method' => $validated['payment_method'],
                    'status' => 'completed',
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($lineItems as $entry) {
                    /** @var Item $item */
                    $item = $entry['model'];
                    $qty = $entry['qty'];

                    $item->stock -= $qty;
                    $item->save();

                    PosSaleItem::create([
                        'pos_sale_id' => $sale->id,
                        'item_id' => $item->id,
                        'quantity' => $qty,
                        'buy_price' => $item->buy_price,
                        'sell_price' => $item->sell_price,
                        'subtotal' => $entry['subtotal'],
                    ]);

                    StockTransaction::create([
                        'user_id' => auth()->id(),
                        'item_id' => $item->id,
                        'transaction_type' => 'keluar',
                        'quantity' => $qty,
                        'unit_price' => $item->sell_price,
                        'transaction_date' => now(),
                        'notes' => "Penjualan Kasir POS ({$invoice})",
                    ]);

                    if ($item->stock <= $item->minimum_stock) {
                        $lowStockTriggered[] = $item;
                    }
                }

                return $sale;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        foreach ($lowStockTriggered as $lowItem) {
            TelegramAlertService::sendLowStockAlert($lowItem, auth()->user()->name);
        }

        return response()->json([
            'message' => 'Transaksi berhasil!',
            'receipt_url' => route('pos.receipt', $sale),
        ]);
    }

    public function history(Request $request)
    {
        $query = PosSale::with(['user', 'voider', 'items.item'])->latest();

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        if ($request->filled('status') && in_array($request->status, ['completed', 'void'], true)) {
            $query->where('status', $request->status);
        }

        $sales = $query->get();
        $validSales = $sales->where('status', '!=', 'void');
        $summaryRevenue = (int) $validSales->sum('total_amount');
        $summaryProfit = (int) $validSales->sum('total_profit');

        return view('pos.history', compact('sales', 'summaryRevenue', 'summaryProfit'));
    }

    public function void(Request $request, PosSale $sale)
    {
        $validated = $request->validate([
            'void_reason' => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($sale, $validated) {
                $lockedSale = PosSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

                if ($lockedSale->status === 'void') {
                    throw new \RuntimeException('Transaksi ini sudah dibatalkan (VOID) sebelumnya.');
                }

                $saleItems = $lockedSale->items()->orderBy('item_id')->get();
                foreach ($saleItems as $row) {
                    $item = Item::withTrashed()->whereKey($row->item_id)->lockForUpdate()->first();
                    if ($item) {
                        $item->stock += $row->quantity;
                        $item->save();

                        StockTransaction::create([
                            'user_id' => auth()->id(),
                            'item_id' => $item->id,
                            'transaction_type' => 'masuk',
                            'quantity' => $row->quantity,
                            'unit_price' => $row->sell_price,
                            'transaction_date' => now(),
                            'notes' => "[VOID {$lockedSale->invoice_number}] {$validated['void_reason']}",
                        ]);
                    }
                }

                $lockedSale->update([
                    'status' => 'void',
                    'void_reason' => $validated['void_reason'],
                    'voided_by' => auth()->id(),
                    'voided_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pos.history')
            ->with('success', "Transaksi {$sale->invoice_number} berhasil di-batalkan & stok telah dikembalikan!");
    }

    public function receipt(PosSale $sale)
    {
        $sale->load(['items.item', 'user', 'voider']);

        return view('pos.receipt', compact('sale'));
    }
}