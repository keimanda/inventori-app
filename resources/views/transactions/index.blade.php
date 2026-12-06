@extends('layouts.app')

@section('title', 'Mutasi Stok - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Mutasi Stok</h1>
    <div class="d-flex flex-wrap gap-1">
        <a href="{{ route('transactions.create', ['type' => 'masuk']) }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-lg"></i> Masuk
        </a>
        <a href="{{ route('transactions.create', ['type' => 'keluar']) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-dash-lg"></i> Keluar
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('transactions.create', ['type' => 'opname']) }}" class="btn btn-soft btn-sm">
                <i class="bi bi-clipboard2-check"></i> Opname
            </a>
            <a href="{{ route('users.index') }}#resetDataSection" class="btn btn-soft text-danger btn-sm" title="Reset Data">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        @endif
    </div>
</div>

<div class="content-card mb-3 py-3">
    <form action="{{ route('transactions.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Dari</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label mb-1">Sampai</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label mb-1">Jenis</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="masuk" {{ request('type') === 'masuk' ? 'selected' : '' }}>Masuk</option>
                <option value="keluar" {{ request('type') === 'keluar' ? 'selected' : '' }}>Keluar</option>
                <option value="opname" {{ request('type') === 'opname' ? 'selected' : '' }}>Opname</option>
            </select>
        </div>
        <div class="col-6 col-md-4 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm">Reset</a>
            <a href="{{ route('transactions.export', request()->only(['start_date', 'end_date', 'type'])) }}"
               class="btn btn-soft text-success btn-sm flex-grow-1 text-nowrap">
                <i class="bi bi-file-earmark-excel me-1"></i> Excel
            </a>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="transactionTable" style="width:100%;">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $transaction)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="text-nowrap text-secondary small num-tabular" data-order="{{ $transaction->transaction_date->timestamp }}">
                            {{ $transaction->transaction_date->format('d/m/y H:i') }}
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $transaction->item->name ?? 'Barang dihapus' }}</div>
                            <small class="text-secondary">{{ $transaction->item->item_code ?? '-' }}</small>
                        </td>
                        <td>
                            @if($transaction->transaction_type === 'masuk')
                                <span class="badge badge-stock-safe rounded-pill px-3">Masuk</span>
                            @elseif($transaction->transaction_type === 'keluar')
                                <span class="badge badge-stock-low rounded-pill px-3">Keluar</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3">Opname</span>
                            @endif
                        </td>
                        <td class="text-nowrap num-tabular">
                            <strong>{{ $transaction->quantity }}</strong> {{ $transaction->item->unit ?? '' }}
                        </td>
                        <td class="text-nowrap num-tabular">Rp {{ number_format($transaction->quantity * $transaction->unit_price, 0, ',', '.') }}</td>
                        <td>
                            <div class="small fw-semibold">{{ $transaction->user->name ?? '-' }}</div>
                            <small class="text-secondary">{{ $transaction->notes ?: '-' }}</small>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/2.3.0/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.3.0/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.3.0/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function () {
    $('#transactionTable').DataTable({
        pageLength: 10,
        order: [[1, 'desc']],
        columnDefs: [{ orderable: false, targets: [0] }],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_",
            info: "_START_–_END_ dari _TOTAL_",
            infoEmpty: "0 data",
            emptyTable: "Belum ada mutasi",
            zeroRecords: "Tidak ditemukan",
            paginate: { previous: "‹", next: "›" }
        }
    });
});
</script>
@endpush
