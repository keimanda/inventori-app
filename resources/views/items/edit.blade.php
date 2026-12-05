@extends('layouts.app')

@section('title', 'Edit Barang - Stockify POS')

@section('content')

<div class="mb-4">
    <a href="{{ route('items.index') }}" class="text-decoration-none text-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Data Barang
    </a>
    <h2 class="fw-bold mt-3">Edit Barang</h2>
    <p class="text-secondary">Perbarui informasi {{ $item->name }}.</p>
</div>

<div class="content-card">
    <form action="{{ route('items.update', $item) }}" method="POST">
        @csrf
        @method('PUT')

        @php $currentImg = old('image_data', $item->image_data); @endphp
        <input type="hidden" name="image_data" id="image_data" value="{{ $currentImg }}">

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">Foto Visual Barang</label>
                <div class="d-flex align-items-center gap-3 flex-wrap p-3 rounded-3 border bg-light">
                    <div class="d-flex align-items-center justify-content-center bg-white border rounded-3 overflow-hidden"
                         style="width:104px;height:104px;flex-shrink:0;">
                        <img id="imagePreview" src="{{ $currentImg }}" alt="Preview"
                             class="{{ $currentImg ? '' : 'd-none' }}" style="width:100%;height:100%;object-fit:cover;">
                        <i id="imagePlaceholder" class="bi bi-image text-secondary fs-1 {{ $currentImg ? 'd-none' : '' }}"></i>
                    </div>
                    <div class="d-flex gap-2">
                        <label class="btn btn-outline-primary btn-sm mb-0" style="cursor:pointer;">
                            <i class="bi bi-camera me-1"></i> Ganti Foto
                            <input type="file" id="manualImageInput" accept="image/*" class="d-none">
                        </label>
                        <button type="button" id="btnRemoveImage" class="btn btn-outline-danger btn-sm {{ $currentImg ? '' : 'd-none' }}">
                            <i class="bi bi-trash me-1"></i> Hapus Foto
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Kode Barang <span class="text-danger">*</span></label>
                <input type="text" name="item_code" class="form-control" value="{{ old('item_code', $item->item_code) }}" required>
                @error('item_code')<small class="text-danger">{{ $message }}</small>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Barcode (EAN / QR)</label>
                <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $item->barcode) }}">
                @error('barcode')<small class="text-danger">{{ $message }}</small>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $item->name) }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Tipe / Varian</label>
                <input type="text" name="item_type" class="form-control" value="{{ old('item_type', $item->item_type) }}">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $item->category_id) == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
                <select name="unit" class="form-select" required>
                    @foreach(['pcs', 'botol', 'pack', 'box', 'lusin', 'karton', 'kg', 'gram', 'unit', 'buah', 'set', 'rim'] as $unit)
                        <option value="{{ $unit }}" {{ old('unit', $item->unit) == $unit ? 'selected' : '' }}>
                            {{ ucfirst($unit) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Harga Beli / Modal (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="buy_price" id="buy_price" class="form-control" value="{{ old('buy_price', $item->buy_price) }}" min="0" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Harga Jual Kasir (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control" value="{{ old('sell_price', $item->sell_price) }}" min="0" required>
                <small id="marginPreview" class="fw-semibold"></small>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Stok Saat Ini</label>
                <input type="number" class="form-control bg-light" value="{{ $item->stock }}" disabled>
                <small class="text-secondary">Lewat Masuk/Keluar/Opname</small>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Min. Stok <span class="text-danger">*</span></label>
                <input type="number" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', $item->minimum_stock) }}" min="0" required>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Lokasi Rak</label>
                <input type="text" name="rack_location" class="form-control" value="{{ old('rack_location', $item->rack_location) }}" placeholder="Misal: Rak A-1">
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Tgl Kedaluwarsa</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $item->expiry_date?->format('Y-m-d')) }}">
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Deskripsi</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $item->description) }}</textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('items.index') }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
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
    el.textContent = `Estimasi Laba: Rp ${diff.toLocaleString('id-ID')} (${pct}%)`;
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