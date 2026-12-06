@extends('layouts.app')

@section('title', 'Input Mutasi - Stockify POS')

@section('content')

<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h1 class="page-title">
            @if($type === 'masuk') Stok Masuk
            @elseif($type === 'keluar') Stok Keluar
            @else Stock Opname
            @endif
        </h1>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger py-2 px-3 small">
        <ul class="mb-0 ps-3">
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
                <label class="form-label">Produk <span class="text-danger">*</span></label>
                <input type="text" id="itemSearchFilter" class="form-control form-control-sm mb-2" placeholder="Cari produk / kode...">
                <select name="item_id" id="itemSelect" class="form-select" required>
                    <option value="">Pilih produk</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-search="{{ strtolower($item->name . ' ' . $item->item_code . ' ' . $item->barcode) }}"
                                {{ old('item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->item_code }} — {{ $item->name }} (Stok: {{ $item->stock }} {{ $item->unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Waktu (WIB) <span class="text-danger">*</span></label>
                <input type="datetime-local" name="transaction_date" class="form-control"
                    value="{{ old('transaction_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">
                    {{ $type === 'opname' ? 'Stok Fisik Sebenarnya' : 'Jumlah' }} <span class="text-danger">*</span>
                </label>
                <input type="number" name="quantity" class="form-control num-tabular"
                    value="{{ old('quantity') }}"
                    placeholder="{{ $type === 'opname' ? 'Hasil hitung fisik' : '0' }}"
                    min="{{ $type === 'opname' ? 0 : 1 }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">
                    Catatan @if($type === 'opname')<span class="text-danger">*</span>@endif
                </label>
                <input type="text" name="notes" class="form-control" {{ $type === 'opname' ? 'required' : '' }}
                    value="{{ old('notes') }}"
                    placeholder="{{ $type === 'opname' ? 'Alasan selisih (rusak / expired / hilang)' : 'Opsional (supplier / no. faktur)' }}">
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('transactions.index') }}" class="btn btn-soft">Batal</a>
            <button type="submit" class="btn {{ $type === 'masuk' ? 'btn-success' : ($type === 'keluar' ? 'btn-danger' : 'btn-warning') }}">
                Simpan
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
