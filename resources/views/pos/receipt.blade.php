@extends('layouts.app')

@section('title', 'Struk ' . $sale->invoice_number . ' - Stockify POS')

@section('content')

<style>
@media print {
    .sidebar, .topbar, .mobile-nav, .no-print { display: none !important; }
    .main-content { margin-left: 0 !important; padding-bottom: 0 !important; }
    .page-content { padding: 0 !important; }
    #receiptPaper { box-shadow: none !important; border: none !important; max-width: 80mm !important; margin: 0 auto !important; }
}
</style>

<div class="d-flex justify-content-center flex-wrap gap-2 mb-3 no-print">
    <a href="{{ route('pos.index') }}" class="btn btn-outline-primary">
        <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
    </a>
    <a href="{{ route('pos.history') }}" class="btn btn-outline-secondary">
        <i class="bi bi-receipt me-1"></i> Riwayat Struk
    </a>
    <button onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer me-1"></i> Cetak Struk
    </button>
</div>

<div id="receiptPaper" class="content-card mx-auto" style="max-width:360px;font-family:monospace;">
    @if($sale->status === 'void')
        <div class="alert alert-danger text-center py-1 fw-bold mb-2">
            *** TRANSAKSI DIBATALKAN (VOID) ***
        </div>
    @endif

    <div class="text-center border-bottom pb-2 mb-2">
        <h5 class="fw-bold mb-0">STOCKIFY POS</h5>
        <small class="text-secondary">Struk Pembayaran Resmi</small>
        <div class="small mt-1">{{ $sale->invoice_number }}</div>
        <div class="small text-secondary">{{ $sale->created_at->format('d/m/Y H:i') }} WIB · Kasir: {{ $sale->user->name ?? '-' }}</div>
    </div>

    <div class="border-bottom pb-2 mb-2">
        @foreach($sale->items as $row)
            <div class="mb-2">
                <div class="fw-bold small">{{ $row->item->name ?? 'Barang' }}</div>
                <div class="d-flex justify-content-between small">
                    <span>{{ $row->quantity }} × Rp {{ number_format($row->sell_price, 0, ',', '.') }}</span>
                    <span>Rp {{ number_format($row->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="small">
        @if(($sale->discount_amount ?? 0) > 0)
            <div class="d-flex justify-content-between">
                <span>SUBTOTAL</span>
                <span>Rp {{ number_format($sale->total_amount + $sale->discount_amount, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between text-danger">
                <span>DISKON</span>
                <span>-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="d-flex justify-content-between fw-bold fs-6">
            <span>TOTAL</span>
            <span>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
        </div>
        <div class="d-flex justify-content-between">
            <span>BAYAR ({{ strtoupper($sale->payment_method) }})</span>
            <span>Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
        </div>
        <div class="d-flex justify-content-between">
            <span>KEMBALI</span>
            <span>Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    @if($sale->notes)
        <div class="small text-secondary mt-2 pt-2 border-top">Catatan: {{ $sale->notes }}</div>
    @endif

    @if($sale->status === 'void')
        <div class="small text-danger mt-2 pt-2 border-top">
            VOID oleh {{ $sale->voider->name ?? 'Admin' }} ({{ $sale->voided_at?->format('d/m/Y H:i') }}): {{ $sale->void_reason }}
        </div>
    @endif

    <div class="text-center small text-secondary mt-3 pt-2 border-top">
        Terima kasih telah berbelanja!
    </div>
</div>

@endsection