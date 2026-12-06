@extends('layouts.app')

@section('title', 'Edit Produk - Stockify POS')

@section('content')

<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('items.index') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h1 class="page-title">Edit Produk</h1>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('items.update', $item) }}" method="POST">
        @csrf
        @method('PUT')

        @php $currentImg = old('image_data', $item->image_data); @endphp
        <input type="hidden" name="image_data" id="image_data" value="{{ $currentImg }}">

        <div class="row g-3">
            <div class="col-12">
                <div class="d-flex align-items-center gap-3 flex-wrap p-3 rounded-3 border" style="background:#f8fafc;">
                    <div class="d-flex align-items-center justify-content-center bg-white border rounded-3 overflow-hidden"
                         style="width:84px;height:84px;flex-shrink:0;">
                        <img id="imagePreview" src="{{ $currentImg }}" alt="Preview"
                             class="{{ $currentImg ? '' : 'd-none' }}" style="width:100%;height:100%;object-fit:cover;">
                        <i id="imagePlaceholder" class="bi bi-image text-secondary fs-2 {{ $currentImg ? 'd-none' : '' }}"></i>
                    </div>
                    <div class="d-flex gap-2">
                        <label class="btn btn-soft btn-sm mb-0" style="cursor:pointer;">
                            <i class="bi bi-camera me-1"></i> Ganti Foto
                            <input type="file" id="manualImageInput" accept="image/*" class="d-none">
                        </label>
                        <button type="button" id="btnRemoveImage" class="btn btn-soft text-danger btn-sm {{ $currentImg ? '' : 'd-none' }}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">SKU / Kode <span class="text-danger">*</span></label>
                <input type="text" name="item_code" class="form-control" value="{{ old('item_code', $item->item_code) }}" required>
                @error('item_code')<small class="text-danger">{{ $message }}</small>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Barcode</label>
                <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $item->barcode) }}">
                @error('barcode')<small class="text-danger">{{ $message }}</small>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $item->name) }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Varian</label>
                <input type="text" name="item_type" class="form-control" value="{{ old('item_type', $item->item_type) }}">
            </div>

            <div class="col-6">
                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $item->category_id) == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6">
                <label class="form-label">Satuan <span class="text-danger">*</span></label>
                <select name="unit" class="form-select" required>
                    @foreach(['pcs', 'botol', 'pack', 'box', 'lusin', 'karton', 'kg', 'gram', 'unit', 'buah', 'set', 'rim'] as $unit)
                        <option value="{{ $unit }}" {{ old('unit', $item->unit) == $unit ? 'selected' : '' }}>
                            {{ ucfirst($unit) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6">
                <label class="form-label">Harga Modal (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="buy_price" id="buy_price" class="form-control num-tabular" value="{{ old('buy_price', $item->buy_price) }}" min="0" required>
            </div>

            <div class="col-6">
                <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control num-tabular" value="{{ old('sell_price', $item->sell_price) }}" min="0" required>
                <small id="marginPreview" class="fw-semibold"></small>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Stok</label>
                <input type="number" class="form-control bg-light num-tabular" value="{{ $item->stock }}" disabled>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Min. Stok <span class="text-danger">*</span></label>
                <input type="number" name="minimum_stock" class="form-control num-tabular" value="{{ old('minimum_stock', $item->minimum_stock) }}" min="0" required>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Lokasi Rak</label>
                <input type="text" name="rack_location" class="form-control" value="{{ old('rack_location', $item->rack_location) }}" placeholder="Rak A-1">
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Kedaluwarsa</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $item->expiry_date?->format('Y-m-d')) }}">
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $item->description) }}</textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('items.index') }}" class="btn btn-soft">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script>
function updateMargin() {
    const buy = Number(document.getElementById('buy_price').value || 0);
    const sell = Number(document.getElementById('sell_price').value || 0);
    const el = document.getElementById('marginPreview');
    const diff = sell - buy;
    const pct = buy > 0 ? Math.round((diff / buy) * 100) : 100;
    el.className = diff >= 0 ? 'small fw-semibold text-success' : 'small fw-semibold text-danger';
    el.textContent = `Laba: Rp ${diff.toLocaleString('id-ID')} (${pct}%)`;
}
document.getElementById('buy_price').addEventListener('input', updateMargin);
document.getElementById('sell_price').addEventListener('input', updateMargin);
updateMargin();

const imgPreview = document.getElementById('imagePreview');
const imgPlaceholder = document.getElementById('imagePlaceholder');
const imgDataInput = document.getElementById('image_data');
const btnRemoveImage = document.getElementById('btnRemoveImage');

btnRemoveImage.addEventListener('click', () => {
    imgPreview.src = '';
    imgPreview.classList.add('d-none');
    imgPlaceholder.classList.remove('d-none');
    imgDataInput.value = '';
    btnRemoveImage.classList.add('d-none');
});

document.getElementById('manualImageInput').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
            let w = img.width, h = img.height;
            if (w > 500) { h = Math.round((h * 500) / w); w = 500; }
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
            ctx.drawImage(img, 0, 0, w, h);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.78);
            imgPreview.src = dataUrl;
            imgPreview.classList.remove('d-none');
            imgPlaceholder.classList.add('d-none');
            imgDataInput.value = dataUrl;
            btnRemoveImage.classList.remove('d-none');
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
    e.target.value = '';
});
</script>
@endpush
