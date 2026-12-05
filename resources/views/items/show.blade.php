@extends('layouts.app')

@section('title', 'Detail Barang - Stockify POS')

@section('content')

<style>
@media print {
    .sidebar, .topbar, .mobile-nav, .no-print { display: none !important; }
    .main-content { margin-left: 0 !important; padding-bottom: 0 !important; }
    #barcodeLabelCard { border: 1px dashed #333 !important; box-shadow: none !important; }
}
</style>

<div class="mb-4 no-print">
    <a href="{{ route('items.index') }}" class="text-decoration-none text-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Data Barang
    </a>
    <h2 class="fw-bold mt-3">Detail Barang</h2>
</div>

<div class="row g-3">
    <div class="col-lg-8 no-print">
        <div class="content-card h-100">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    @if($item->image_data)
                        <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                             class="rounded-4 border shadow-sm" style="width:110px;height:110px;object-fit:cover;">
                    @else
                        <div class="rounded-4 border bg-light d-flex align-items-center justify-content-center text-secondary"
                             style="width:110px;height:110px;">
                            <i class="bi bi-box-seam fs-1"></i>
                        </div>
                    @endif

                    <div>
                        <h3 class="fw-bold mb-1">{{ $item->name }}</h3>
                        <p class="text-secondary mb-1">
                            {{ $item->item_code }} @if($item->item_type) · {{ $item->item_type }} @endif
                        </p>
                        @if($item->stock <= $item->minimum_stock)
                            <span class="badge badge-stock-low rounded-pill px-3">Stok Menipis</span>
                        @else
                            <span class="badge badge-stock-safe rounded-pill px-3">Stok Aman</span>
                        @endif
                        @if($item->is_expired)
                            <span class="badge bg-danger rounded-pill px-3">EXPIRED</span>
                        @elseif($item->is_expiring_soon)
                            <span class="badge bg-warning text-dark rounded-pill px-3">Hampir Expired</span>
                        @endif
                    </div>
                </div>

                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('items.edit', $item) }}" class="btn btn-warning">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                @endif
            </div>

            <hr>

            <div class="row g-4 mt-1">
                <div class="col-md-4">
                    <small class="text-secondary">Kategori</small>
                    <h6>{{ $item->category->name ?? '-' }}</h6>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">Barcode</small>
                    <h6>{{ $item->barcode ?: '-' }}</h6>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">Lokasi Rak / Expired</small>
                    <h6>{{ $item->rack_location ?: '-' }} · {{ $item->expiry_date ? $item->expiry_date->format('d/m/Y') : '-' }}</h6>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">Harga Beli / Modal</small>
                    <h5 class="fw-bold">Rp {{ number_format($item->buy_price, 0, ',', '.') }}</h5>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">Harga Jual Kasir</small>
                    <h5 class="fw-bold text-primary">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</h5>
                    <small class="text-success">Laba: Rp {{ number_format($item->sell_price - $item->buy_price, 0, ',', '.') }}</small>
                </div>
                <div class="col-md-4">
                    <small class="text-secondary">Stok (Min: {{ $item->minimum_stock }})</small>
                    <h5 class="fw-bold">{{ $item->stock }} {{ $item->unit }}</h5>
                </div>
                <div class="col-12">
                    <small class="text-secondary">Deskripsi</small>
                    <p class="mb-0">{{ $item->description ?: 'Tidak ada deskripsi.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div id="barcodeLabelCard" class="content-card text-center">
            <h6 class="fw-bold mb-1">{{ $item->name }}</h6>
            <div class="text-primary fw-bold mb-2">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</div>
            <svg id="itemBarcodeSvg" class="w-100"></svg>
            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm w-100 mt-3 no-print">
                <i class="bi bi-printer me-1"></i> Cetak Label Barcode
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
JsBarcode("#itemBarcodeSvg", @json($item->barcode ?: $item->item_code), {
    format: "CODE128",
    lineColor: "#17243d",
    width: 1.8,
    height: 60,
    displayValue: true,
    fontSize: 13
});
</script>
@endpush