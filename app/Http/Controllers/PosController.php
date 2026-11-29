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
            'payment_method' => 'required|in:tunai,qris,transfer',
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
                $totalAmount = 0;
                $totalProfit = 0;
                $lineItems = [];

                foreach ($cartMap as $itemId => $qty) {
                    $item = Item::whereKey($itemId)->lockForUpdate()->firstOrFail();

                    if ($item->stock < $qty) {
                        throw new \RuntimeException(
                            "Stok {$item->name} tidak mencukupi (tersedia: {$item->stock} {$item->unit})."
                        );
                    }

                    // Harga dihitung 100% dari database server (anti manipulasi Inspect Element)
                    $subtotal = $item->sell_price * $qty;
                    $profit = ($item->sell_price - $item->buy_price) * $qty;

                    $totalAmount += $subtotal;
                    $totalProfit += $profit;

                    $lineItems[] = [
                        'model' => $item,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }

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
                    'total_profit' => $totalProfit,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $paidAmount - $totalAmount,
                    'payment_method' => $validated['payment_method'],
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

                    // Catat otomatis ke Riwayat Transaksi Stok agar audit tetap 100% sinkron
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

        // Kirim notifikasi Telegram di luar DB transaction agar tidak menahan lock database
        foreach ($lowStockTriggered as $lowItem) {
            TelegramAlertService::sendLowStockAlert($lowItem, auth()->user()->name);
        }

        return response()->json([
            'message' => 'Transaksi berhasil!',
            'receipt_url' => route('pos.receipt', $sale),
        ]);
    }

    public function receipt(PosSale $sale)
    {
        $sale->load(['items.item', 'user']);

        return view('pos.receipt', compact('sale'));
    }
}