@extends('layouts.app')

@section('title', 'Riwayat Struk POS - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Riwayat Struk POS</h2>
        <p class="text-secondary mb-0">Cetak ulang struk atau batalkan (VOID/Retur) transaksi kasir.</p>
    </div>
    <a href="{{ route('pos.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="stat-card" style="background:#e4efff">
            <div class="text-secondary small">Total Omzet (Filter Aktif, Non-VOID)</div>
            <h4 class="fw-bold text-primary mb-0">Rp {{ number_format($summaryRevenue, 0, ',', '.') }}</h4>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card" style="background:#dcf8ec">
            <div class="text-secondary small">Estimasi Laba (Filter Aktif, Non-VOID)</div>
            <h4 class="fw-bold text-success mb-0">Rp {{ number_format($summaryProfit, 0, ',', '.') }}</h4>
        </div>
    </div>
</div>

<div class="content-card mb-3 py-3">
    <form action="{{ route('pos.history') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                <option value="void" {{ request('status') === 'void' ? 'selected' : '' }}>VOID / Batal</option>
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('pos.history') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="posHistoryTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Invoice & Waktu</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td data-order="{{ $sale->created_at->timestamp }}">
                            <div class="fw-semibold">{{ $sale->invoice_number }}</div>
                            <small class="text-secondary">{{ $sale->created_at->format('d/m/Y H:i') }} WIB · {{ $sale->items->count() }} item</small>
                        </td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $sale->payment_method }}</span></td>
                        <td>
                            <div class="fw-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</div>
                            @if(($sale->discount_amount ?? 0) > 0)
                                <small class="text-danger">Diskon Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</small>
                            @endif
                        </td>
                        <td>
                            @if($sale->status === 'void')
                                <span class="badge bg-danger rounded-pill px-3">VOID</span>
                            @else
                                <span class="badge bg-success rounded-pill px-3">Selesai</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('pos.receipt', $sale) }}" class="btn btn-sm btn-outline-primary" title="Cetak Ulang Struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                                @if(auth()->user()->role === 'admin' && $sale->status !== 'void')
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            onclick="openVoidModal('{{ route('pos.void', $sale) }}', '{{ $sale->invoice_number }}')"
                                            title="VOID / Retur">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->role === 'admin')
<div class="modal fade" id="voidModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="voidForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">Batalkan / VOID Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-2">Invoice: <strong id="voidInvoiceText"></strong></p>
                <p class="small text-secondary">Stok seluruh barang pada transaksi ini akan dikembalikan otomatis ke gudang.</p>
                <label class="form-label fw-semibold small">Alasan VOID / Retur <span class="text-danger">*</span></label>
                <input type="text" name="void_reason" class="form-control" required placeholder="Contoh: Salah input jumlah / pembeli batal">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Konfirmasi VOID</button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/2.3.0/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.3.0/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.3.0/js/dataTables.bootstrap5.min.js"></script>
<script>
function openVoidModal(actionUrl, invoiceNo) {
    document.getElementById('voidForm').action = actionUrl;
    document.getElementById('voidInvoiceText').textContent = invoiceNo;
    new bootstrap.Modal(document.getElementById('voidModal')).show();
}
$(document).ready(function () {
    $('#posHistoryTable').DataTable({
        pageLength: 10,
        order: [[1, 'desc']],
        columnDefs: [{ orderable: false, targets: [0, 6] }],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 data",
            emptyTable: "Belum ada transaksi POS",
            zeroRecords: "Transaksi tidak ditemukan",
            paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
        }
    });
});
</script>
@endpush