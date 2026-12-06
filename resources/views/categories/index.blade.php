@extends('layouts.app')

@section('title', 'Kategori - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Kategori</h1>
    <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </a>
</div>

<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold mb-1">Total Kategori</div>
            <div class="fs-4 fw-bold text-primary num-tabular">{{ $categories->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold mb-1">Total Produk</div>
            <div class="fs-4 fw-bold text-success num-tabular">{{ $categories->sum('items_count') }}</div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="categoryTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kategori</th>
                    <th>Deskripsi</th>
                    <th>Produk</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td class="text-secondary">{{ $category->description ?: '-' }}</td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 num-tabular">
                                {{ $category->items_count }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-soft" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                      onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-soft text-danger" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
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
    $('#categoryTable').DataTable({
        pageLength: 10,
        columnDefs: [{ orderable: false, targets: [0, 4] }],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_",
            info: "_START_–_END_ dari _TOTAL_",
            infoEmpty: "0 data",
            emptyTable: "Belum ada kategori",
            zeroRecords: "Tidak ditemukan",
            paginate: { previous: "‹", next: "›" }
        }
    });
});
</script>
@endpush
