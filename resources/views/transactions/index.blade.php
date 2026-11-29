@extends('layouts.app')

@section('title', 'Riwayat Transaksi - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Riwayat Transaksi</h2>
        <p class="text-secondary mb-0">Audit lengkap barang masuk, keluar, kasir POS, dan stock opname.</p>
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
        @endif
    </div>
</div>

<!-- Filter & Export Excel -->
<div class="content-card mb-3 py-3">
    <form action="{{ route('transactions.export') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-4">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-4">
            <button type="submit" class="btn btn-outline-success btn-sm w-100">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download Laporan Excel (CSV)
            </button>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="transactionTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>

            <tbody>
                @foreach($transactions as $transaction)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td data-order="{{ $transaction->transaction_date->timestamp }}">
                            {{ $transaction->transaction_date->format('d/m/Y H:i') }}
                        </td>
                        <td>{{ $transaction->item->item_code ?? '-' }}</td>
                        <td class="fw-semibold">{{ $transaction->item->name ?? 'Barang dihapus' }}</td>
                        <td>
                            @if($transaction->transaction_type === 'masuk')
                                <span class="badge bg-success rounded-pill px-3">Masuk</span>
                            @elseif($transaction->transaction_type === 'keluar')
                                <span class="badge bg-danger rounded-pill px-3">Keluar</span>
                            @else
                                <span class="badge bg-warning text-dark rounded-pill px-3">Opname</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $transaction->quantity }}</strong>
                            {{ $transaction->item->unit ?? '' }}
                        </td>
                        <td>Rp {{ number_format($transaction->quantity * $transaction->unit_price, 0, ',', '.') }}</td>
                        <td>{{ $transaction->user->name ?? '-' }}</td>
                        <td>{{ $transaction->notes ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/2.3.0/css/dataTables.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.3.0/js/dataTables.min.js"></script>
<script>
    $(document).ready(function () {
        $('#transactionTable').DataTable({
            pageLength: 10,
            order: [[1, 'desc']],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                emptyTable: "Belum ada transaksi",
                zeroRecords: "Transaksi tidak ditemukan",
                paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
            }
        });
    });
</script>
@endpush