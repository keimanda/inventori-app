@extends('layouts.app')

@section('title', 'Dashboard - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Dashboard</h2>
        <p class="text-secondary mb-0">Ringkasan inventori, omzet kasir, dan pergerakan stok (WIB).</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pos.index') }}" class="btn btn-primary">
            <i class="bi bi-cart-check me-1"></i> Buka Kasir POS
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('items.create') }}" class="btn btn-outline-primary">
                <i class="bi bi-camera me-1"></i> Scan Barang AI
            </a>
        @endif
    </div>
</div>

<!-- Kartu Metrik Bisnis -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card" style="background:#e4efff">
            <div class="text-secondary small">Omzet Kasir Hari Ini</div>
            <h3 class="fw-bold text-primary mb-0">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</h3>
            <small class="text-primary">Penjualan selesai (tidak termasuk VOID)</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="background:#dcf8ec">
            <div class="text-secondary small">Estimasi Laba Kotor Hari Ini</div>
            <h3 class="fw-bold text-success mb-0">Rp {{ number_format($todayProfit, 0, ',', '.') }}</h3>
            <small class="text-success">Selisih harga jual, modal, & diskon</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="background:#ffecd7">
            <div class="text-secondary small">Total Nilai Aset Gudang</div>
            <h3 class="fw-bold text-warning-emphasis mb-0">Rp {{ number_format($assetValue, 0, ',', '.') }}</h3>
            <small class="text-warning-emphasis">{{ $totalItems }} jenis · {{ number_format($totalStock) }} unit</small>
        </div>
    </div>
</div>

<!-- Grafik 7 Hari + Ringkasan Stok -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="content-card h-100">
            <h5 class="fw-bold mb-3">
                <i class="bi bi-bar-chart-line text-primary me-2"></i>Pergerakan Stok 7 Hari Terakhir
            </h5>
            <div style="position:relative;height:250px;width:100%;">
                <canvas id="stockChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="content-card h-100 d-flex flex-column justify-content-between">
            <div>
                <h5 class="fw-bold mb-3">Status Gudang</h5>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-secondary">Total Barang</span>
                    <strong>{{ $totalItems }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-secondary">Total Unit Stok</span>
                    <strong>{{ number_format($totalStock) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-secondary">Kategori</span>
                    <strong>{{ $totalCategories }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-danger fw-semibold">Stok Menipis</span>
                    <span class="badge badge-stock-low rounded-pill px-3">{{ $lowStock }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-warning-emphasis fw-semibold">Expired / ≤30 Hari</span>
                    <span class="badge bg-warning text-dark rounded-pill px-3">{{ $expiringCount }}</span>
                </div>
            </div>
            <a href="{{ route('transactions.export') }}" class="btn btn-outline-success w-100 mt-3 text-nowrap">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)
            </a>
        </div>
    </div>
</div>

@if($expiringItems->isNotEmpty())
<div class="content-card mb-3 border border-warning-subtle" style="background:#fffdf5;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold text-warning-emphasis mb-0">
            <i class="bi bi-calendar-x me-2"></i>Peringatan Kedaluwarsa (≤ 30 Hari)
        </h6>
        <a href="{{ route('items.index', ['status' => 'expiring']) }}" class="text-decoration-none small text-nowrap">Lihat semua →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Rak</th>
                    <th>Stok</th>
                    <th>Tgl Expired</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expiringItems as $exp)
                    <tr>
                        <td class="fw-semibold">{{ $exp->name }}</td>
                        <td>{{ $exp->rack_location ?: '-' }}</td>
                        <td>{{ $exp->stock }} {{ $exp->unit }}</td>
                        <td>
                            @if($exp->is_expired)
                                <span class="badge bg-danger">EXPIRED ({{ $exp->expiry_date->format('d/m/Y') }})</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ $exp->expiry_date->format('d/m/Y') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Stok Rendah & Barang Terbaru -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="content-card h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-exclamation-circle text-danger me-2"></i>Barang Stok Menipis
                </h5>
                <a href="{{ route('items.index', ['status' => 'low']) }}" class="text-decoration-none small text-nowrap">Lihat semua →</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Stok</th>
                            <th>Min</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStockItems as $item)
                            <tr>
                                <td>{{ $item->item_code }}</td>
                                <td>{{ $item->name }}</td>
                                <td>
                                    <span class="badge badge-stock-low rounded-pill">
                                        {{ $item->stock }} {{ $item->unit }}
                                    </span>
                                </td>
                                <td>{{ $item->minimum_stock }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-secondary">Semua stok dalam kondisi aman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="content-card h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">Barang Terbaru</h5>
                <a href="{{ route('items.index') }}" class="text-decoration-none small text-nowrap">Lihat semua →</a>
            </div>

            @forelse($latestItems as $item)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        @if($item->image_data)
                            <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                                 class="rounded-2 border flex-shrink-0" style="width:40px;height:40px;object-fit:cover;">
                        @else
                            <div class="rounded-2 border bg-light d-flex align-items-center justify-content-center text-secondary flex-shrink-0"
                                 style="width:40px;height:40px;">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        @endif
                        <div class="text-truncate">
                            <div class="fw-semibold small text-truncate">{{ $item->name }}</div>
                            <small class="text-secondary">{{ $item->category->name ?? '-' }} · Rp {{ number_format($item->sell_price, 0, ',', '.') }}</small>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0 ms-2">
                        <span class="fw-bold">{{ $item->stock }}</span>
                        <small class="text-secondary">{{ $item->unit }}</small>
                    </div>
                </div>
            @empty
                <p class="text-secondary text-center py-4">Belum ada barang.</p>
            @endforelse
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('stockChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [
            {
                label: 'Barang Masuk',
                data: @json($chartMasuk),
                backgroundColor: '#198754',
                borderRadius: 6
            },
            {
                label: 'Barang Keluar / Terjual',
                data: @json($chartKeluar),
                backgroundColor: '#3478f6',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>
@endpush