@extends('layouts.app')

@section('title', 'Tambah Barang - Stockify POS')

@section('content')

<div class="mb-4">
    <a href="{{ route('items.index') }}" class="text-decoration-none text-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Data Barang
    </a>
    <h2 class="fw-bold mt-3">Tambah Barang</h2>
    <p class="text-secondary">Masukkan informasi barang baru atau gunakan AI Smart Scan.</p>
</div>

<div class="content-card mb-4 border border-primary-subtle" style="background:#f8fbff;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-primary mb-1">
                <i class="bi bi-upc-scan me-2"></i>AI Smart Scan Barang
            </h5>
            <small class="text-secondary">
                Foto fisik barang atau kemasan — foto langsung tersimpan sekaligus mengisi form otomatis.
            </small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnScanBarcode">
                <i class="bi bi-qr-code-scan me-1"></i> Scan Barcode
            </button>
            <label class="btn btn-primary btn-sm mb-0" style="cursor:pointer;">
                <i class="bi bi-camera me-1"></i> Foto Barang (AI)
                <input type="file" id="aiImageInput" accept="image/*" capture="environment" class="d-none">
            </label>
        </div>
    </div>

    <div id="barcodeScannerWrap" class="mt-3 d-none">
        <div class="d-flex justify-content-between align-items-center mb-2" style="max-width:340px;">
            <span class="small fw-semibold text-primary">Arahkan ke barcode kemasan</span>
            <button type="button" class="btn btn-sm btn-outline-danger py-0" id="btnStopBarcode">Tutup Kamera</button>
        </div>
        <div id="barcodeReader" style="max-width:340px;"></div>
    </div>

    <div id="scanStatus" class="small mt-2 fw-semibold"></div>
</div>

<div class="content-card">
    <form action="{{ route('items.store') }}" method="POST">
        @csrf
        <input type="hidden" name="image_data" id="image_data" value="{{ old('image_data') }}">

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">Foto Visual Barang</label>
                <div class="d-flex align-items-center gap-3 flex-wrap p-3 rounded-3 border bg-light">
                    <div class="d-flex align-items-center justify-content-center bg-white border rounded-3 overflow-hidden"
                         style="width:104px;height:104px;flex-shrink:0;">
                        <img id="imagePreview" src="{{ old('image_data') }}" alt="Preview"
                             class="{{ old('image_data') ? '' : 'd-none' }}" style="width:100%;height:100%;object-fit:cover;">
                        <i id="imagePlaceholder" class="bi bi-image text-secondary fs-1 {{ old('image_data') ? 'd-none' : '' }}"></i>
                    </div>
                    <div>
                        <p class="mb-2 small text-secondary">Otomatis terisi dari <strong>Foto Barang (AI)</strong> atau pilih manual.</p>
                        <div class="d-flex gap-2">
                            <label class="btn btn-outline-secondary btn-sm mb-0" style="cursor:pointer;">
                                <i class="bi bi-upload me-1"></i> Pilih Foto Manual
                                <input type="file" id="manualImageInput" accept="image/*" class="d-none">
                            </label>
                            <button type="button" id="btnRemoveImage" class="btn btn-outline-danger btn-sm {{ old('image_data') ? '' : 'd-none' }}">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Kode Barang / SKU <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" name="item_code" id="item_code"
                        class="form-control @error('item_code') is-invalid @enderror"
                        value="{{ old('item_code') }}" placeholder="Contoh: BRG001" required>
                    <button type="button" class="btn btn-outline-secondary" id="btnAutoSku" title="Generate Kode Otomatis">
                        <i class="bi bi-magic"></i> Auto
                    </button>
                </div>
                @error('item_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Barcode (EAN / QR)</label>
                <input type="text" name="barcode" id="barcode"
                    class="form-control @error('barcode') is-invalid @enderror"
                    value="{{ old('barcode') }}" placeholder="Scan barcode atau kosongkan">
                @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}" placeholder="Masukkan nama barang" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Tipe / Varian</label>
                <input type="text" name="item_type" id="item_type" class="form-control"
                    value="{{ old('item_type') }}" placeholder="Contoh: Regular 20gr / Botol 600ml">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
                <select name="unit" id="unit" class="form-select" required>
                    @foreach(['pcs', 'botol', 'pack', 'box', 'lusin', 'karton', 'kg', 'gram', 'unit', 'buah', 'set', 'rim'] as $u)
                        <option value="{{ $u }}" {{ old('unit', 'pcs') == $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Harga Beli / Modal (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="buy_price" id="buy_price" class="form-control"
                    value="{{ old('buy_price', 0) }}" min="0" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Harga Jual Kasir (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control"
                    value="{{ old('sell_price', 0) }}" min="0" required>
                <small id="marginPreview" class="text-success fw-semibold"></small>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Stok Awal <span class="text-danger">*</span></label>
                <input type="number" name="stock" class="form-control" value="{{ old('stock', 0) }}" min="0" required>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Min. Stok <span class="text-danger">*</span></label>
                <input type="number" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', 5) }}" min="0" required>
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Lokasi Rak</label>
                <input type="text" name="rack_location" class="form-control" value="{{ old('rack_location') }}" placeholder="Misal: Rak A-1">
            </div>

            <div class="col-md-3 col-6">
                <label class="form-label fw-semibold">Tgl Kedaluwarsa</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Deskripsi</label>
                <textarea name="description" id="description" class="form-control" rows="2"
                    placeholder="Keterangan barang (opsional)">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('items.index') }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Barang
            </button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
const statusEl = document.getElementById('scanStatus');
const imgPreview = document.getElementById('imagePreview');
const imgPlaceholder = document.getElementById('imagePlaceholder');
const imgDataInput = document.getElementById('image_data');
const btnRemoveImage = document.getElementById('btnRemoveImage');

// Auto-generate SKU
document.getElementById('btnAutoSku').addEventListener('click', () => {
    const rand = Math.floor(1000 + Math.random() * 9000);
    document.getElementById('item_code').value = 'BRG-' + rand;
});

// Preview Margin Laba Real-Time
function updateMargin() {
    const buy = Number(document.getElementById('buy_price').value || 0);
    const sell = Number(document.getElementById('sell_price').value || 0);
    const el = document.getElementById('marginPreview');
    if (sell === 0 && buy === 0) { el.textContent = ''; return; }
    const diff = sell - buy;
    const pct = buy > 0 ? Math.round((diff / buy) * 100) : 100;
    el.className = diff >= 0 ? 'small fw-semibold text-success' : 'small fw-semibold text-danger';
    el.textContent = `Estimasi Laba: Rp ${diff.toLocaleString('id-ID')} (${pct}%)`;
}
document.getElementById('buy_price').addEventListener('input', updateMargin);
document.getElementById('sell_price').addEventListener('input', updateMargin);
updateMargin();

function compressImage(file, maxWidth, quality) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca file gambar.'));
        reader.onload = (ev) => {
            const img = new Image();
            img.onerror = () => reject(new Error('File bukan gambar yang valid.'));
            img.onload = () => {
                let w = img.width, h = img.height;
                if (w > maxWidth) { h = Math.round((h * maxWidth) / w); w = maxWidth; }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);
                const dataUrl = canvas.toDataURL('image/jpeg', quality);
                canvas.toBlob((blob) => blob ? resolve({ blob, dataUrl }) : reject(new Error('Gagal kompres.')), 'image/jpeg', quality);
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

function setVisualPreview(dataUrl) {
    imgPreview.src = dataUrl;
    imgPreview.classList.remove('d-none');
    imgPlaceholder.classList.add('d-none');
    imgDataInput.value = dataUrl;
    btnRemoveImage.classList.remove('d-none');
}

btnRemoveImage.addEventListener('click', () => {
    imgPreview.src = '';
    imgPreview.classList.add('d-none');
    imgPlaceholder.classList.remove('d-none');
    imgDataInput.value = '';
    btnRemoveImage.classList.add('d-none');
});

document.getElementById('manualImageInput').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    try {
        const thumb = await compressImage(file, 500, 0.78);
        setVisualPreview(thumb.dataUrl);
    } catch (err) { alert(err.message); }
    finally { e.target.value = ''; }
});

let html5QrCode = null;
const scannerWrap = document.getElementById('barcodeScannerWrap');

async function stopBarcodeCamera() {
    if (html5QrCode) {
        try { await html5QrCode.stop(); } catch (e) {}
        html5QrCode = null;
    }
    scannerWrap.classList.add('d-none');
}

document.getElementById('btnStopBarcode').addEventListener('click', stopBarcodeCamera);

document.getElementById('btnScanBarcode').addEventListener('click', async () => {
    await stopBarcodeCamera();
    scannerWrap.classList.remove('d-none');
    statusEl.className = 'small mt-2 text-primary';
    statusEl.textContent = 'Menyalakan kamera barcode...';

    html5QrCode = new Html5Qrcode("barcodeReader");
    try {
        await html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 120 } },
            async (decodedText) => {
                document.getElementById('barcode').value = decodedText;
                statusEl.className = 'small mt-2 text-success';
                statusEl.textContent = `Barcode terbaca: ${decodedText}. Sekarang klik "Foto Barang (AI)" untuk auto-isi.`;
                await stopBarcodeCamera();
            }
        );
    } catch (err) {
        statusEl.className = 'small mt-2 text-danger';
        statusEl.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera aktif.';
    }
});

document.getElementById('aiImageInput').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    statusEl.className = 'small mt-2 text-primary';
    statusEl.textContent = 'Mengompres foto & menganalisis dengan AI...';

    try {
        const thumb = await compressImage(file, 500, 0.78);
        setVisualPreview(thumb.dataUrl);

        const aiImg = await compressImage(file, 1024, 0.85);
        const formData = new FormData();
        formData.append('image', aiImg.blob, 'scan.jpg');
        formData.append('barcode', document.getElementById('barcode').value);

        const res = await fetch("{{ route('items.smart-scan') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData
        });

        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal memproses scan AI.');

        if (data.suggested_code) document.getElementById('item_code').value = data.suggested_code;
        if (data.barcode_detected && !document.getElementById('barcode').value) {
            document.getElementById('barcode').value = data.barcode_detected;
        }
        if (data.name) document.getElementById('name').value = data.name;
        if (data.item_type) document.getElementById('item_type').value = data.item_type;
        if (data.category_id) document.getElementById('category_id').value = data.category_id;
        if (data.unit) document.getElementById('unit').value = data.unit;
        if (data.estimated_buy_price) document.getElementById('buy_price').value = data.estimated_buy_price;
        if (data.estimated_sell_price) document.getElementById('sell_price').value = data.estimated_sell_price;
        if (data.description) document.getElementById('description').value = data.description;
        updateMargin();

        statusEl.className = 'small mt-2 text-success';
        statusEl.textContent = `Data & foto berhasil diisi otomatis (${data.model_used || 'AI'})! Periksa lalu klik Simpan.`;
    } catch (err) {
        statusEl.className = 'small mt-2 text-danger';
        statusEl.textContent = err.message;
    } finally {
        e.target.value = '';
    }
});
</script>
@endpush