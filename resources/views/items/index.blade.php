@extends('layouts.app')

@section('title', 'Data Barang - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h2 class="fw-bold mb-1">Data Barang</h2>
        <p class="text-secondary mb-0">Kelola seluruh barang inventori, rak, expired, & harga kasir.</p>
    </div>

    @if(auth()->user()->role === 'admin')
        <a href="{{ route('items.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Barang
        </a>
    @endif
</div>

<!-- Filter Kategori & Status Stok -->
<div class="content-card mb-3 py-3">
    <form action="{{ route('items.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-4">
            <label class="form-label small fw-semibold mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="low" {{ request('status') === 'low' ? 'selected' : '' }}>Stok Menipis</option>
                <option value="expiring" {{ request('status') === 'expiring' ? 'selected' : '' }}>Expired / ≤30 Hari</option>
            </select>
        </div>
        <div class="col-12 col-md-4 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Terapkan Filter</button>
            <a href="{{ route('items.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="itemsTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Barang</th>
                    <th>Kode / Rak</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($item->image_data)
                                    <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                                         class="rounded-3 border" style="width:44px;height:44px;object-fit:cover;flex-shrink:0;">
                                @else
                                    <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center text-secondary"
                                         style="width:44px;height:44px;flex-shrink:0;">
                                        <i class="bi bi-box-seam fs-5"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    @if($item->item_type)
                                        <small class="text-secondary d-block">{{ $item->item_type }}</small>
                                    @endif
                                    @if($item->is_expired)
                                        <span class="badge bg-danger" style="font-size:10px;">EXPIRED {{ $item->expiry_date->format('d/m/Y') }}</span>
                                    @elseif($item->is_expiring_soon)
                                        <span class="badge bg-warning text-dark" style="font-size:10px;">Exp: {{ $item->expiry_date->format('d/m/Y') }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $item->item_code }}</div>
                            @if($item->rack_location)
                                <small class="text-secondary"><i class="bi bi-geo-alt"></i> {{ $item->rack_location }}</small>
                            @endif
                        </td>
                        <td>{{ $item->category->name ?? '-' }}</td>
                        <td class="text-nowrap">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td>
                        <td class="text-nowrap">{{ $item->stock }} {{ $item->unit }}</td>
                        <td>
                            @if($item->stock <= $item->minimum_stock)
                                <span class="badge badge-stock-low rounded-pill px-3">Menipis</span>
                            @else
                                <span class="badge badge-stock-safe rounded-pill px-3">Aman</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('items.show', $item) }}" class="btn btn-sm btn-outline-info" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(auth()->user()->role === 'admin')
                                    <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('items.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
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
    $('#itemsTable').DataTable({
        pageLength: 10,
        columnDefs: [{ orderable: false, targets: [0, 7] }],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            emptyTable: "Belum ada data barang",
            zeroRecords: "Data tidak ditemukan",
            paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
        }
    });
});
</script>
@endpush