@extends('layouts.app')

@section('title', 'Input Transaksi - Stockify POS')

@section('content')

<div class="mb-4">
    <a href="{{ route('transactions.index') }}" class="text-decoration-none text-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Riwayat
    </a>

    <h2 class="fw-bold mt-3">
        @if($type === 'masuk') Barang Masuk
        @elseif($type === 'keluar') Barang Keluar
        @else Stock Opname (Penyesuaian Fisik)
        @endif
    </h2>

    <p class="text-secondary">
        @if($type === 'masuk') Catat barang baru/restock dari supplier ke gudang.
        @elseif($type === 'keluar') Catat barang yang keluar dari gudang.
        @else Masukkan jumlah stok fisik hasil hitung ulang beserta alasan selisihnya (rusak/expired/hilang).
        @endif
    </p>
</div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content-card">
    <form action="{{ route('transactions.store') }}" method="POST">
        @csrf

        <input type="hidden" name="transaction_type" value="{{ $type }}">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pilih Barang</label>
                <select name="item_id" class="form-select" required>
                    <option value="">-- Pilih Barang --</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->item_code }} - {{ $item->name }} (Stok Sistem: {{ $item->stock }} {{ $item->unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Jenis Transaksi</label>
                <input type="text" class="form-control bg-light" value="{{ strtoupper($type) }}" disabled>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    {{ $type === 'opname' ? 'Stok Fisik Sebenarnya' : 'Jumlah Barang' }}
                </label>
                <input type="number" name="quantity" class="form-control"
                    value="{{ old('quantity') }}"
                    placeholder="{{ $type === 'opname' ? 'Masukkan hasil hitung fisik' : 'Masukkan jumlah' }}"
                    min="{{ $type === 'opname' ? 0 : 1 }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Tanggal Transaksi</label>
                <input type="datetime-local" name="transaction_date" class="form-control"
                    value="{{ old('transaction_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">
                    Catatan {{ $type === 'opname' ? '(Wajib isi alasan selisih)' : '(Opsional)' }}
                </label>
                <textarea name="notes" class="form-control" rows="3" {{ $type === 'opname' ? 'required' : '' }}
                    placeholder="{{ $type === 'opname' ? 'Contoh: 2 pcs kemasan robek / kadaluwarsa saat cek gudang' : 'Contoh: Restock dari Supplier ABC' }}">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('transactions.index') }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn {{ $type === 'masuk' ? 'btn-success' : ($type === 'keluar' ? 'btn-danger' : 'btn-warning') }}">
                <i class="bi bi-save me-1"></i> Simpan {{ ucfirst($type) }}
            </button>
        </div>
    </form>
</div>

@endsection