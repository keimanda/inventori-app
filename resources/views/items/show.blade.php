@extends('layouts.app')

@section('title', 'Detail Produk - Stockify POS')

@section('content')

<style>
@media print {
    .sidebar, .topbar, .mobile-nav, .no-print { display: none !important; }
    .main-content { margin-left: 0 !important; padding-bottom: 0 !important; }
    #barcodeLabelCard { border: 1px dashed #333 !important; box-shadow: none !important; }
}
</style>

<div class="page-header no-print">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('items.index') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h1 class="page-title">Detail Produk</h1>
    </div>
    @if(auth()->user()->role === 'admin')
        <a href="{{ route('items.edit', $item) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-8 no-print">
        <div class="content-card h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($item->image_data)
                    <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                         class="rounded-4 border" style="width:92px;height:92px;object-fit:cover;flex-shrink:0;">
                @else
                    <div class="rounded-4 border d-flex align-items-center justify-content-center text-secondary"
                         style="width:92px;height:92px;flex-shrink:0;background:#f8fafc;">
                        <i class="bi bi-box-seam fs-1"></i>
                    </div>
                @endif

                <div>
                    <h4 class="fw-bold mb-1">{{ $item->name }}</h4>
                    <div class="text-secondary small mb-2">
                        {{ $item->item_code }} @if($item->item_type) · {{ $item->item_type }} @endif
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        @if($item->stock <= $item->minimum_stock)
                            <span class="badge badge-stock-low rounded-pill px-3">Menipis</span>
                        @else
                            <span class="badge badge-stock-safe rounded-pill px-3">Aman</span>
                        @endif
                        @if($item->is_expired)
                            <span class="badge bg-danger rounded-pill px-3">EXPIRED</span>
                        @elseif($item->is_expiring_soon)
                            <span class="badge bg-warning text-dark rounded-pill px-3">Hampir Expired</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="row g-3 pt-3 border-top">
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Kategori</small>
                    <span class="fw-semibold">{{ $item->category->name ?? '-' }}</span>
                </div>
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Barcode</small>
                    <span class="fw-semibold">{{ $item->barcode ?: '-' }}</span>
                </div>
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Rak · Expired</small>
                    <span class="fw-semibold">{{ $item->rack_location ?: '-' }} · {{ $item->expiry_date ? $item->expiry_date->format('d/m/Y') : '-' }}</span>
                </div>
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Modal</small>
                    <span class="fw-bold num-tabular">Rp {{ number_format($item->buy_price, 0, ',', '.') }}</span>
                </div>
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Harga Jual</small>
                    <span class="fw-bold text-primary num-tabular">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                    <small class="text-success d-block num-tabular">+Rp {{ number_format($item->sell_price - $item->buy_price, 0, ',', '.') }}</small>
                </div>
                <div class="col-6 col-md-4">
                    <small class="text-secondary d-block">Stok (Min {{ $item->minimum_stock }})</small>
                    <span class="fw-bold num-tabular">{{ $item->stock }} {{ $item->unit }}</span>
                </div>
                @if($item->description)
                    <div class="col-12 pt-2 border-top">
                        <small class="text-secondary d-block">Deskripsi</small>
                        <p class="mb-0 small">{{ $item->description }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div id="barcodeLabelCard" class="content-card text-center">
            <div class="fw-bold small mb-1">{{ $item->name }}</div>
            <div class="text-primary fw-bold num-tabular mb-2">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</div>
            <svg id="itemBarcodeSvg" class="w-100"></svg>
            <button type="button" onclick="window.print()" class="btn btn-soft btn-sm w-100 mt-3 no-print">
                <i class="bi bi-printer me-1"></i> Cetak Label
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
    lineColor: "#0f172a",
    width: 1.8,
    height: 58,
    displayValue: true,
    fontSize: 13
});
</script>
@endpush
