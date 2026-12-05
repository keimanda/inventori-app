<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Services\TelegramAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockTransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = StockTransaction::with(['item', 'user'])
            ->orderByDesc('transaction_date');

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('type') && in_array($request->type, ['masuk', 'keluar', 'opname'], true)) {
            $query->where('transaction_type', $request->type);
        }

        $transactions = $query->get();

        return view('transactions.index', compact('transactions'));
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'masuk');

        if (! in_array($type, ['masuk', 'keluar', 'opname'], true)) {
            abort(404);
        }

        if ($type === 'opname' && auth()->user()->role !== 'admin') {
            abort(403, 'Stock Opname hanya dapat dilakukan oleh Admin.');
        }

        $items = Item::orderBy('name')->get();

        return view('transactions.create', compact('items', 'type'));
    }

    public function store(Request $request)
    {
        $type = $request->input('transaction_type');

        if ($type === 'opname' && auth()->user()->role !== 'admin') {
            abort(403, 'Stock Opname hanya dapat dilakukan oleh Admin.');
        }

        $validated = $request->validate([
            'item_id' => 'required|exists:items,id',
            'transaction_type' => 'required|in:masuk,keluar,opname',
            'quantity' => $type === 'opname' ? 'required|integer|min:0' : 'required|integer|min:1',
            'transaction_date' => 'required|date',
            'notes' => $type === 'opname' ? 'required|string|max:1000' : 'nullable|string|max:1000',
        ]);

        $updatedItem = null;

        try {
            DB::transaction(function () use ($validated, &$updatedItem) {
                $item = Item::whereKey($validated['item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($validated['transaction_type'] === 'opname') {
                    $oldStock = $item->stock;
                    $newStock = (int) $validated['quantity'];
                    $diff = abs($newStock - $oldStock);

                    $item->stock = $newStock;
                    $item->save();

                    StockTransaction::create([
                        'user_id' => auth()->id(),
                        'item_id' => $item->id,
                        'transaction_type' => 'opname',
                        'quantity' => $diff,
                        'unit_price' => $item->buy_price,
                        'transaction_date' => $validated['transaction_date'],
                        'notes' => "[Opname: {$oldStock} -> {$newStock}] {$validated['notes']}",
                    ]);
                } else {
                    if ($validated['transaction_type'] === 'keluar'
                        && $item->stock < $validated['quantity']) {
                        throw new \RuntimeException(
                            'Stok tidak mencukupi. Stok tersedia: ' . $item->stock
                        );
                    }

                    if ($validated['transaction_type'] === 'masuk') {
                        $item->stock += $validated['quantity'];
                    } else {
                        $item->stock -= $validated['quantity'];
                    }

                    $item->save();

                    $validated['user_id'] = auth()->id();
                    $validated['unit_price'] = $validated['transaction_type'] === 'keluar'
                        ? $item->sell_price
                        : $item->buy_price;

                    StockTransaction::create($validated);
                }

                $updatedItem = $item;
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        if ($updatedItem && $updatedItem->stock <= $updatedItem->minimum_stock) {
            TelegramAlertService::sendLowStockAlert($updatedItem, auth()->user()->name);
        }

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan dan stok telah diperbarui!');
    }

    /**
     * Export Laporan Excel Asli (.xlsx) berdesain profesional & aman dari Excel Formula Injection
     */
    public function exportCsv(Request $request)
    {
        $query = StockTransaction::with(['item', 'user'])->orderByDesc('transaction_date');

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('type') && in_array($request->type, ['masuk', 'keluar', 'opname'], true)) {
            $query->where('transaction_type', $request->type);
        }

        $rows = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Transaksi');

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'LAPORAN MUTASI INVENTORI & PENJUALAN — STOCKIFY POS');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17243D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $periode = ($request->start_date || $request->end_date)
            ? ($request->start_date ?: 'Awal') . ' s/d ' . ($request->end_date ?: 'Sekarang')
            : 'Semua Periode';

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', "Periode: {$periode}   |   Dicetak: " . now()->format('d/m/Y H:i') . ' WIB   |   Oleh: ' . auth()->user()->name);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EBF2FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $headers = [
            'A' => 'No',
            'B' => 'Tanggal & Waktu',
            'C' => 'Kode Barang',
            'D' => 'Nama Barang',
            'E' => 'Jenis',
            'F' => 'Jumlah',
            'G' => 'Satuan',
            'H' => 'Harga Satuan',
            'I' => 'Subtotal',
            'J' => 'Petugas',
            'K' => 'Catatan',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}4", $title);
        }

        $sheet->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3478F6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->freezePane('A5');

        $startDataRow = 5;
        $rowNum = $startDataRow;

        foreach ($rows as $index => $tx) {
            $subtotal = $tx->quantity * $tx->unit_price;
            $typeUpper = strtoupper($tx->transaction_type);

            $sheet->setCellValue("A{$rowNum}", $index + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", $tx->transaction_date->format('d/m/Y H:i'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", (string) ($tx->item->item_code ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowNum}", (string) ($tx->item->name ?? 'Barang dihapus'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", $typeUpper, DataType::TYPE_STRING);
            $sheet->setCellValue("F{$rowNum}", (int) $tx->quantity);
            $sheet->setCellValueExplicit("G{$rowNum}", (string) ($tx->item->unit ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("H{$rowNum}", (int) $tx->unit_price);
            $sheet->setCellValue("I{$rowNum}", (int) $subtotal);
            $sheet->setCellValueExplicit("J{$rowNum}", (string) ($tx->user->name ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("K{$rowNum}", (string) ($tx->notes ?: '-'), DataType::TYPE_STRING);

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:K{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            $badgeColors = match ($tx->transaction_type) {
                'masuk' => ['bg' => 'DCF7E9', 'fg' => '16864C'],
                'keluar' => ['bg' => 'FFE3E8', 'fg' => 'D63352'],
                default => ['bg' => 'FEF3C7', 'fg' => 'B45309'],
            };
            $sheet->getStyle("E{$rowNum}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $badgeColors['fg']]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $badgeColors['bg']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $sheet->getRowDimension($rowNum)->setRowHeight(21);
            $rowNum++;
        }

        $lastDataRow = $rowNum - 1;

        if ($lastDataRow >= $startDataRow) {
            $sheet->getStyle("A{$startDataRow}:K{$lastDataRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("A{$startDataRow}:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$startDataRow}:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$startDataRow}:I{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
        }

        $totalRow = $rowNum;
        $sheet->mergeCells("A{$totalRow}:E{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL KESELURUHAN');
        $sheet->setCellValue("F{$totalRow}", $rows->isEmpty() ? 0 : "=SUM(F{$startDataRow}:F{$lastDataRow})");
        $sheet->setCellValue("I{$totalRow}", $rows->isEmpty() ? 0 : "=SUM(I{$startDataRow}:I{$lastDataRow})");

        $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '17243D']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '94A3B8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("I{$totalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getRowDimension($totalRow)->setRowHeight(26);

        foreach (array_keys($headers) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Laporan-Transaksi-Stockify-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}