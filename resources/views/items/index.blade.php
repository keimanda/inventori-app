@extends('layouts.app')

@section('title', 'Produk - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Produk</h1>
    @if(auth()->user()->role === 'admin')
        <a href="{{ route('items.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Produk
        </a>
    @endif
</div>

<div class="content-card mb-3 py-3">
    <form action="{{ route('items.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-4">
            <label class="form-label mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="low" {{ request('status') === 'low' ? 'selected' : '' }}>Stok Menipis</option>
                <option value="expiring" {{ request('status') === 'expiring' ? 'selected' : '' }}>Expired / ≤30 Hari</option>
            </select>
        </div>
        <div class="col-12 col-md-4 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('items.index') }}" class="btn btn-soft btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="itemsTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Produk</th>
                    <th>SKU / Rak</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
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
                                         class="rounded-3 border" style="width:42px;height:42px;object-fit:cover;flex-shrink:0;">
                                @else
                                    <div class="rounded-3 border d-flex align-items-center justify-content-center text-secondary"
                                         style="width:42px;height:42px;flex-shrink:0;background:#f8fafc;">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    @if($item->item_type)
                                        <small class="text-secondary d-block">{{ $item->item_type }}</small>
                                    @endif
                                    @if($item->is_expired)
                                        <span class="badge bg-danger" style="font-size:10px;">EXP {{ $item->expiry_date->format('d/m/y') }}</span>
                                    @elseif($item->is_expiring_soon)
                                        <span class="badge bg-warning text-dark" style="font-size:10px;">Exp {{ $item->expiry_date->format('d/m/y') }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold small">{{ $item->item_code }}</div>
                            @if($item->rack_location)
                                <small class="text-secondary">{{ $item->rack_location }}</small>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-secondary border">{{ $item->category->name ?? '-' }}</span></td>
                        <td class="text-nowrap fw-semibold num-tabular">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td>
                        <td class="text-nowrap num-tabular">{{ $item->stock }} {{ $item->unit }}</td>
                        <td>
                            @if($item->stock <= $item->minimum_stock)
                                <span class="badge badge-stock-low rounded-pill px-3">Menipis</span>
                            @else
                                <span class="badge badge-stock-safe rounded-pill px-3">Aman</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('items.show', $item) }}" class="btn btn-sm btn-soft" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(auth()->user()->role === 'admin')
                                    <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-soft" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('items.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft text-danger" title="Hapus">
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
            lengthMenu: "Tampilkan _MENU_",
            info: "_START_–_END_ dari _TOTAL_",
            infoEmpty: "0 data",
            infoFiltered: "(dari _MAX_)",
            emptyTable: "Belum ada produk",
            zeroRecords: "Tidak ditemukan",
            paginate: { previous: "‹", next: "›" }
        }
    });
});
</script>
@endpush
