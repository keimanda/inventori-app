<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\PosSale;
use App\Models\StockTransaction;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalItems = Item::count();
        $totalStock = Item::sum('stock');
        $lowStock = Item::whereColumn('stock', '<=', 'minimum_stock')->count();
        $totalCategories = Category::count();

        // Hanya hitung penjualan valid (abaikan transaksi VOID)
        $todayRevenue = PosSale::whereDate('created_at', today())
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'void'))
            ->sum('total_amount');

        $todayProfit = PosSale::whereDate('created_at', today())
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'void'))
            ->sum('total_profit');

        $assetValue = (int) Item::selectRaw('COALESCE(SUM(stock * buy_price), 0) as total')->value('total');

        $lowStockItems = Item::with('category')
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->take(5)
            ->get();

        // Peringatan Barang Expired atau Hampir Expired (<= 30 hari)
        $expiringItems = Item::with('category')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30))
            ->orderBy('expiry_date')
            ->take(5)
            ->get();

        $expiringCount = Item::whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30))
            ->count();

        $latestItems = Item::with('category')
            ->latest()
            ->take(5)
            ->get();

        // Data Grafik 7 Hari Terakhir (WIB & database-agnostic)
        $startDate = now()->subDays(6)->startOfDay();
        $recentTx = StockTransaction::where('transaction_date', '>=', $startDate)->get();

        $chartLabels = [];
        $chartMasuk = [];
        $chartKeluar = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $key = $day->format('Y-m-d');
            $chartLabels[] = $day->format('d M');

            $dayTx = $recentTx->filter(fn ($t) => $t->transaction_date->format('Y-m-d') === $key);
            $chartMasuk[] = (int) $dayTx->where('transaction_type', 'masuk')->sum('quantity');
            $chartKeluar[] = (int) $dayTx->where('transaction_type', 'keluar')->sum('quantity');
        }

        return view('dashboard', compact(
            'totalItems',
            'totalStock',
            'lowStock',
            'totalCategories',
            'todayRevenue',
            'todayProfit',
            'assetValue',
            'lowStockItems',
            'expiringItems',
            'expiringCount',
            'latestItems',
            'chartLabels',
            'chartMasuk',
            'chartKeluar'
        ));
    }
}