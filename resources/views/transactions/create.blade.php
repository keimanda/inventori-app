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
        @else Masukkan jumlah stok fisik hasil hitung ulang beserta alasan selisihnya.
        @endif
    </p>
</div>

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
                <label class="form-label fw-semibold">Pilih Barang <span class="text-danger">*</span></label>
                <input type="text" id="itemSearchFilter" class="form-control form-control-sm mb-2"
                       placeholder="Ketik nama / kode / barcode untuk menyaring daftar...">
                <select name="item_id" id="itemSelect" class="form-select" required>
                    <option value="">-- Pilih Barang --</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-search="{{ strtolower($item->name . ' ' . $item->item_code . ' ' . $item->barcode) }}"
                                {{ old('item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->item_code }} - {{ $item->name }} (Stok: {{ $item->stock }} {{ $item->unit }})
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
                    {{ $type === 'opname' ? 'Stok Fisik Sebenarnya' : 'Jumlah Barang' }} <span class="text-danger">*</span>
                </label>
                <input type="number" name="quantity" class="form-control"
                    value="{{ old('quantity') }}"
                    placeholder="{{ $type === 'opname' ? 'Masukkan hasil hitung fisik' : 'Masukkan jumlah' }}"
                    min="{{ $type === 'opname' ? 0 : 1 }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Tanggal & Jam (WIB) <span class="text-danger">*</span></label>
                <input type="datetime-local" name="transaction_date" class="form-control"
                    value="{{ old('transaction_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">
                    Catatan
                    @if($type === 'opname')
                        <span class="text-danger">*</span> <small class="text-secondary">(Wajib isi alasan selisih)</small>
                    @else
                        <small class="text-secondary">(Opsional)</small>
                    @endif
                </label>
                <textarea name="notes" class="form-control" rows="3" {{ $type === 'opname' ? 'required' : '' }}
                    placeholder="{{ $type === 'opname' ? 'Contoh: 2 pcs kemasan robek / kadaluwarsa saat cek gudang' : 'Contoh: Restock dari Supplier ABC / No. Faktur #123' }}">{{ old('notes') }}</textarea>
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

@push('scripts')
<script>
document.getElementById('itemSearchFilter').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    const select = document.getElementById('itemSelect');
    Array.from(select.options).forEach((opt, i) => {
        if (i === 0) return;
        const hay = opt.dataset.search || opt.textContent.toLowerCase();
        opt.hidden = q !== '' && !hay.includes(q);
    });
});
</script>
@endpush