@extends('layouts.app')

@section('title', 'Dashboard - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Dashboard</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('pos.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-bag-check me-1"></i> Kasir POS
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('items.create') }}" class="btn btn-soft btn-sm">
                <i class="bi bi-camera me-1"></i> Scan AI
            </a>
        @endif
    </div>
</div>

<!-- KPI Cards (Compact 2-col on Mobile, 4-col on Desktop) -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Omzet Hari Ini</span>
                <div class="kpi-icon" style="background:#eff6ff;color:#1a56db;width:32px;height:32px;font-size:15px;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="fs-5 fw-bold num-tabular text-dark">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Laba Hari Ini</span>
                <div class="kpi-icon" style="background:#ecfdf5;color:#059669;width:32px;height:32px;font-size:15px;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
            <div class="fs-5 fw-bold num-tabular text-success">Rp {{ number_format($todayProfit, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Nilai Aset</span>
                <div class="kpi-icon" style="background:#fffbeb;color:#d97706;width:32px;height:32px;font-size:15px;">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
            <div class="fs-5 fw-bold num-tabular text-dark">Rp {{ number_format($assetValue, 0, ',', '.') }}</div>
            <small class="text-secondary">{{ $totalItems }} SKU · {{ number_format($totalStock) }} unit</small>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Perlu Perhatian</span>
                <div class="kpi-icon" style="background:#fef2f2;color:#dc2626;width:32px;height:32px;font-size:15px;">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-5 fw-bold num-tabular text-danger">{{ $lowStock }}</span>
                <small class="text-secondary">menipis</small>
                @if($expiringCount > 0)
                    <span class="text-secondary">·</span>
                    <span class="fw-bold text-warning-emphasis">{{ $expiringCount }}</span>
                    <small class="text-secondary">exp</small>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Chart + Quick Summary -->
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="content-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Pergerakan Stok 7 Hari</h6>
                <a href="{{ route('transactions.export') }}" class="btn btn-soft btn-sm text-nowrap">
                    <i class="bi bi-file-earmark-excel text-success me-1"></i> Excel
                </a>
            </div>
            <div style="position:relative;height:240px;width:100%;">
                <canvas id="stockChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="content-card h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Produk Terbaru</h6>
                    <a href="{{ route('items.index') }}" class="text-decoration-none small fw-semibold">Semua →</a>
                </div>

                @forelse($latestItems as $item)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            @if($item->image_data)
                                <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                                     class="rounded-3 border flex-shrink-0" style="width:38px;height:38px;object-fit:cover;">
                            @else
                                <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center text-secondary flex-shrink-0"
                                     style="width:38px;height:38px;">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                            @endif
                            <div class="text-truncate">
                                <div class="fw-semibold small text-truncate">{{ $item->name }}</div>
                                <small class="text-secondary num-tabular">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border num-tabular ms-2">{{ $item->stock }} {{ $item->unit }}</span>
                    </div>
                @empty
                    <div class="text-secondary text-center py-4 small">Belum ada produk.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@if($expiringItems->isNotEmpty())
<div class="content-card mb-3" style="border-color:#fde68a;background:#fffdf7;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold text-warning-emphasis mb-0">
            <i class="bi bi-calendar-x me-1"></i>Mendekati Kedaluwarsa
        </h6>
        <a href="{{ route('items.index', ['status' => 'expiring']) }}" class="text-decoration-none small fw-semibold">Semua →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Rak</th>
                    <th>Stok</th>
                    <th class="text-end">Expired</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expiringItems as $exp)
                    <tr>
                        <td class="fw-semibold">{{ $exp->name }}</td>
                        <td class="text-secondary">{{ $exp->rack_location ?: '-' }}</td>
                        <td class="num-tabular">{{ $exp->stock }} {{ $exp->unit }}</td>
                        <td class="text-end">
                            @if($exp->is_expired)
                                <span class="badge bg-danger rounded-pill">EXPIRED {{ $exp->expiry_date->format('d/m/Y') }}</span>
                            @else
                                <span class="badge bg-warning text-dark rounded-pill">{{ $exp->expiry_date->format('d/m/Y') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0">Stok Menipis</h6>
        <a href="{{ route('items.index', ['status' => 'low']) }}" class="text-decoration-none small fw-semibold">Semua →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Produk</th>
                    <th class="text-end">Stok</th>
                    <th class="text-end">Min</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lowStockItems as $item)
                    <tr>
                        <td class="text-secondary small">{{ $item->item_code }}</td>
                        <td class="fw-semibold">{{ $item->name }}</td>
                        <td class="text-end">
                            <span class="badge badge-stock-low rounded-pill px-2 num-tabular">{{ $item->stock }} {{ $item->unit }}</span>
                        </td>
                        <td class="text-end text-secondary num-tabular">{{ $item->minimum_stock }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-secondary py-3 small">Semua stok aman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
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
                label: 'Masuk',
                data: @json($chartMasuk),
                backgroundColor: '#10b981',
                borderRadius: 6,
                maxBarThickness: 28
            },
            {
                label: 'Keluar / Terjual',
                data: @json($chartKeluar),
                backgroundColor: '#1a56db',
                borderRadius: 6,
                maxBarThickness: 28
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }
        },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
        }
    }
});
</script>
@endpush
