@extends('layouts.app')

@section('title', 'Struk POS - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Struk POS</h1>
    <a href="{{ route('pos.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Transaksi Baru
    </a>
</div>

<div class="row g-2 g-md-3 mb-3">
    <div class="col-6">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold mb-1">Total Omzet</div>
            <div class="fs-5 fw-bold text-primary num-tabular">Rp {{ number_format($summaryRevenue, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold mb-1">Estimasi Laba</div>
            <div class="fs-5 fw-bold text-success num-tabular">Rp {{ number_format($summaryProfit, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="content-card mb-3 py-3">
    <form action="{{ route('pos.history') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Dari</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Sampai</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                <option value="void" {{ request('status') === 'void' ? 'selected' : '' }}>Trasnsaksi Dibatalkan</option>
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('pos.history') }}" class="btn btn-soft btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="posHistoryTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Invoice</th>
                    <th>Kasir</th>
                    <th>Bayar</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td data-order="{{ $sale->created_at->timestamp }}">
                            <div class="fw-semibold">{{ $sale->invoice_number }}</div>
                            <small class="text-secondary">{{ $sale->created_at->format('d/m/Y H:i') }} · {{ $sale->items->count() }} item</small>
                        </td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $sale->payment_method }}</span></td>
                        <td class="num-tabular">
                            <div class="fw-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</div>
                            @if(($sale->discount_amount ?? 0) > 0)
                                <small class="text-danger">-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</small>
                            @endif
                        </td>
                        <td>
                            @if($sale->status === 'void')
                                <span class="badge badge-stock-low rounded-pill px-3">Dibatalkan</span>
                            @else
                                <span class="badge badge-stock-safe rounded-pill px-3">Selesai</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('pos.receipt', $sale) }}" class="btn btn-sm btn-soft" title="Struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                                @if(auth()->user()->role === 'admin' && $sale->status !== 'void')
                                    <button type="button" class="btn btn-sm btn-soft text-danger"
                                            onclick="openVoidModal('{{ route('pos.void', $sale) }}', '{{ $sale->invoice_number }}')"
                                            title="Dibatalkan">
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
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" id="voidForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger mb-0">Batalkan Transaksi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small fw-semibold mb-2" id="voidInvoiceText"></div>
                <label class="form-label">Alasan <span class="text-danger">*</span></label>
                <input type="text" name="void_reason" class="form-control" required placeholder="Contoh: Salah input / batal">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Batalkan</button>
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
            lengthMenu: "Tampilkan _MENU_",
            info: "_START_–_END_ dari _TOTAL_",
            infoEmpty: "0 data",
            emptyTable: "Belum ada transaksi",
            zeroRecords: "Tidak ditemukan",
            paginate: { previous: "‹", next: "›" }
        }
    });
});
</script>
@endpush
