@extends('layouts.app')

@section('title', 'Riwayat Mutasi - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Riwayat Mutasi Stok</h2>
        <p class="text-secondary mb-0">Audit barang masuk, keluar, penjualan POS, dan stock opname.</p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('transactions.create', ['type' => 'masuk']) }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Masuk
        </a>
        <a href="{{ route('transactions.create', ['type' => 'keluar']) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-dash-circle me-1"></i> Keluar
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('transactions.create', ['type' => 'opname']) }}" class="btn btn-warning btn-sm">
                <i class="bi bi-clipboard-check me-1"></i> Stock Opname
            </a>
            <a href="{{ route('users.index') }}#resetDataSection" class="btn btn-outline-danger btn-sm" title="Kosongkan Riwayat / Reset Data">
                <i class="bi bi-trash3 me-1"></i> Reset Data
            </a>
        @endif
    </div>
</div>

<!-- Filter Tabel Sekaligus Export Excel (.xlsx) -->
<div class="content-card mb-3 py-3">
    <form action="{{ route('transactions.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Jenis</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="masuk" {{ request('type') === 'masuk' ? 'selected' : '' }}>Masuk</option>
                <option value="keluar" {{ request('type') === 'keluar' ? 'selected' : '' }}>Keluar</option>
                <option value="opname" {{ request('type') === 'opname' ? 'selected' : '' }}>Opname</option>
            </select>
        </div>
        <div class="col-6 col-md-4 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="{{ route('transactions.index') }}" class="btn btn-light border btn-sm">Reset</a>
            <a href="{{ route('transactions.export', request()->only(['start_date', 'end_date', 'type'])) }}"
               class="btn btn-outline-success btn-sm flex-grow-1 text-nowrap">
                <i class="bi bi-file-earmark-excel me-1"></i> Excel (.xlsx)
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
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                    <th>Petugas & Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $transaction)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="text-nowrap" data-order="{{ $transaction->transaction_date->timestamp }}">
                            {{ $transaction->transaction_date->format('d/m/Y H:i') }}
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $transaction->item->name ?? 'Barang dihapus' }}</div>
                            <small class="text-secondary">{{ $transaction->item->item_code ?? '-' }}</small>
                        </td>
                        <td>
                            @if($transaction->transaction_type === 'masuk')
                                <span class="badge bg-success rounded-pill px-3">Masuk</span>
                            @elseif($transaction->transaction_type === 'keluar')
                                <span class="badge bg-danger rounded-pill px-3">Keluar</span>
                            @else
                                <span class="badge bg-warning text-dark rounded-pill px-3">Opname</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <strong>{{ $transaction->quantity }}</strong> {{ $transaction->item->unit ?? '' }}
                        </td>
                        <td class="text-nowrap">Rp {{ number_format($transaction->quantity * $transaction->unit_price, 0, ',', '.') }}</td>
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
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 data",
            emptyTable: "Belum ada transaksi",
            zeroRecords: "Transaksi tidak ditemukan",
            paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
        }
    });
});
</script>
@endpush