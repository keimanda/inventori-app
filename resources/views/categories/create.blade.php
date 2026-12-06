@extends('layouts.app')

@section('title', 'Tambah Kategori - Stockify POS')

@section('content')

<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('categories.index') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h1 class="page-title">Tambah Kategori</h1>
    </div>
</div>

<div class="content-card" style="max-width:560px;">
    <form action="{{ route('categories.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}" placeholder="Contoh: Minuman" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="description" class="form-control" rows="2" placeholder="Opsional">{{ old('description') }}</textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('categories.index') }}" class="btn btn-soft">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>

@endsection
