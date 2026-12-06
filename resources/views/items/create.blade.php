@extends('layouts.app')

@section('title', 'Tambah Produk - Stockify POS')

@section('content')

<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('items.index') }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h1 class="page-title">Tambah Produk</h1>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-soft btn-sm" id="btnScanBarcode">
            <i class="bi bi-qr-code-scan me-1"></i> Barcode
        </button>
        <label class="btn btn-primary btn-sm mb-0" style="cursor:pointer;">
            <i class="bi bi-stars me-1"></i> Scan AI
            <input type="file" id="aiImageInput" accept="image/*" capture="environment" class="d-none">
        </label>
    </div>
</div>

<div id="barcodeScannerWrap" class="content-card mb-3 d-none">
    <div class="d-flex justify-content-between align-items-center mb-2" style="max-width:340px;">
        <span class="small fw-bold text-primary">Scanner Barcode</span>
        <button type="button" class="btn btn-sm btn-soft text-danger py-0" id="btnStopBarcode">Tutup</button>
    </div>
    <div id="barcodeReader" style="max-width:340px;"></div>
</div>

<div id="scanStatus" class="mb-2"></div>

<div class="content-card">
    <form action="{{ route('items.store') }}" method="POST">
        @csrf
        <input type="hidden" name="image_data" id="image_data" value="{{ old('image_data') }}">

        <div class="row g-3">
            <div class="col-12">
                <div class="d-flex align-items-center gap-3 flex-wrap p-3 rounded-3 border" style="background:#f8fafc;">
                    <div class="d-flex align-items-center justify-content-center bg-white border rounded-3 overflow-hidden"
                         style="width:84px;height:84px;flex-shrink:0;">
                        <img id="imagePreview" src="{{ old('image_data') }}" alt="Preview"
                             class="{{ old('image_data') ? '' : 'd-none' }}" style="width:100%;height:100%;object-fit:cover;">
                        <i id="imagePlaceholder" class="bi bi-image text-secondary fs-2 {{ old('image_data') ? 'd-none' : '' }}"></i>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-soft btn-sm mb-0" style="cursor:pointer;">
                            <i class="bi bi-upload me-1"></i> Upload Foto
                            <input type="file" id="manualImageInput" accept="image/*" class="d-none">
                        </label>
                        <button type="button" id="btnRemoveImage" class="btn btn-soft text-danger btn-sm {{ old('image_data') ? '' : 'd-none' }}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">SKU / Kode <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" name="item_code" id="item_code"
                        class="form-control @error('item_code') is-invalid @enderror"
                        value="{{ old('item_code') }}" placeholder="BRG-001" required>
                    <button type="button" class="btn btn-soft border" style="border-radius:0 10px 10px 0;" id="btnAutoSku">
                        <i class="bi bi-magic"></i> Auto
                    </button>
                </div>
                @error('item_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Barcode</label>
                <input type="text" name="barcode" id="barcode"
                    class="form-control @error('barcode') is-invalid @enderror"
                    value="{{ old('barcode') }}" placeholder="Opsional">
                @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Varian</label>
                <input type="text" name="item_type" id="item_type" class="form-control"
                    value="{{ old('item_type') }}" placeholder="Misal: 3.5mm / Type-C DSP / 600ml">
                <div id="aiVariantsWrap" class="mt-2 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-secondary fw-semibold" style="font-size:11.5px;">
                            <i class="bi bi-globe2 text-primary me-1"></i>Varian dari Internet (klik untuk pilih):
                        </small>
                    </div>
                    <div id="aiVariantsList" class="d-flex flex-wrap gap-1"></div>
                </div>
            </div>

            <div class="col-6 col-md-6">
                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">Pilih kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-6">
                <label class="form-label">Satuan <span class="text-danger">*</span></label>
                <select name="unit" id="unit" class="form-select" required>
                    @foreach(['pcs', 'botol', 'pack', 'box', 'lusin', 'karton', 'kg', 'gram', 'unit', 'buah', 'set', 'rim'] as $u)
                        <option value="{{ $u }}" {{ old('unit', 'pcs') == $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6">
                <label class="form-label">Harga Modal (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="buy_price" id="buy_price" class="form-control num-tabular"
                    value="{{ old('buy_price', 0) }}" min="0" required>
            </div>

            <div class="col-6">
                <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control num-tabular"
                    value="{{ old('sell_price', 0) }}" min="0" required>
                <small id="marginPreview" class="fw-semibold"></small>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Stok Awal <span class="text-danger">*</span></label>
                <input type="number" name="stock" class="form-control num-tabular" value="{{ old('stock', 0) }}" min="0" required>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Min. Stok <span class="text-danger">*</span></label>
                <input type="number" name="minimum_stock" class="form-control num-tabular" value="{{ old('minimum_stock', 5) }}" min="0" required>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Lokasi Rak</label>
                <input type="text" name="rack_location" class="form-control" value="{{ old('rack_location') }}" placeholder="Rak A-1">
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Kedaluwarsa</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" id="description" class="form-control" rows="2" placeholder="Opsional">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('items.index') }}" class="btn btn-soft">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Produk</button>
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

document.getElementById('btnAutoSku').addEventListener('click', () => {
    document.getElementById('item_code').value = 'BRG-' + Math.floor(1000 + Math.random() * 9000);
});

function updateMargin() {
    const buy = Number(document.getElementById('buy_price').value || 0);
    const sell = Number(document.getElementById('sell_price').value || 0);
    const el = document.getElementById('marginPreview');
    if (sell === 0 && buy === 0) { el.textContent = ''; return; }
    const diff = sell - buy;
    const pct = buy > 0 ? Math.round((diff / buy) * 100) : 100;
    el.className = diff >= 0 ? 'small fw-semibold text-success' : 'small fw-semibold text-danger';
    el.textContent = `Laba: Rp ${diff.toLocaleString('id-ID')} (${pct}%)`;
}
document.getElementById('buy_price').addEventListener('input', updateMargin);
document.getElementById('sell_price').addEventListener('input', updateMargin);
updateMargin();

function prepareScanImages(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca gambar.'));
        reader.onload = (ev) => {
            const img = new Image();
            img.onerror = () => reject(new Error('File bukan gambar valid.'));
            img.onload = () => {
                const renderCanvas = (maxW, q) => {
                    let w = img.width, h = img.height;
                    if (w > maxW) { h = Math.round((h * maxW) / w); w = maxW; }
                    const c = document.createElement('canvas');
                    c.width = w; c.height = h;
                    const ctx = c.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    return c;
                };
                const thumbDataUrl = renderCanvas(420, 0.75).toDataURL('image/jpeg', 0.75);
                const aiCanvas = renderCanvas(768, 0.78);
                aiCanvas.toBlob(
                    (blob) => blob ? resolve({ blob, thumbDataUrl }) : reject(new Error('Gagal kompres gambar.')),
                    'image/jpeg',
                    0.78
                );
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

function fmtShortRp(n) {
    const val = Number(n || 0);
    if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(2).replace(/\.00$/, '') + 'jt';
    if (val >= 10000) return 'Rp ' + Math.round(val / 1000) + 'rb';
    return 'Rp ' + val.toLocaleString('id-ID');
}

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function renderVariantChips(variants, activeLabel) {
    const wrap = document.getElementById('aiVariantsWrap');
    const list = document.getElementById('aiVariantsList');
    if (!Array.isArray(variants) || variants.length === 0) {
        wrap.classList.add('d-none');
        list.innerHTML = '';
        return;
    }

    wrap.classList.remove('d-none');
    list.innerHTML = '';

    variants.forEach((v) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        const isActive = activeLabel && v.label.toLowerCase() === activeLabel.toLowerCase();
        btn.className = 'pill-chip' + (isActive ? ' active' : '');
        btn.style.fontSize = '11.5px';
        btn.style.padding = '4px 10px';
        btn.innerHTML = `<span>${escapeHtml(v.label)}</span>`
            + (v.estimated_sell_price ? `<span class="opacity-75 num-tabular">· ${fmtShortRp(v.estimated_sell_price)}</span>` : '');

        btn.addEventListener('click', () => {
            list.querySelectorAll('.pill-chip').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('item_type').value = v.label;
            if (v.estimated_sell_price) document.getElementById('sell_price').value = v.estimated_sell_price;
            if (v.estimated_buy_price) document.getElementById('buy_price').value = v.estimated_buy_price;
            updateMargin();
        });

        list.appendChild(btn);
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
    try { const img = await prepareScanImages(file); setVisualPreview(img.thumbDataUrl); }
    catch (err) { alert(err.message); }
    finally { e.target.value = ''; }
});

let html5QrCode = null;
const scannerWrap = document.getElementById('barcodeScannerWrap');
async function stopBarcodeCamera() {
    if (html5QrCode) { try { await html5QrCode.stop(); } catch {} html5QrCode = null; }
    scannerWrap.classList.add('d-none');
}
document.getElementById('btnStopBarcode').addEventListener('click', stopBarcodeCamera);

document.getElementById('btnScanBarcode').addEventListener('click', async () => {
    await stopBarcodeCamera();
    scannerWrap.classList.remove('d-none');
    statusEl.innerHTML = '<div class="small fw-semibold text-primary">Menyalakan kamera...</div>';
    html5QrCode = new Html5Qrcode("barcodeReader");
    try {
        await html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 120 } },
            async (decodedText) => {
                document.getElementById('barcode').value = decodedText;
                statusEl.innerHTML = `<div class="small fw-semibold text-success">Barcode terbaca: ${escapeHtml(decodedText)}</div>`;
                await stopBarcodeCamera();
            }
        );
    } catch {
        statusEl.innerHTML = '<div class="small fw-semibold text-danger">Kamera tidak tersedia.</div>';
    }
});

document.getElementById('aiImageInput').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    const tStart = performance.now();
    const renderLoading = () => {
        const sec = ((performance.now() - tStart) / 1000).toFixed(1);
        statusEl.innerHTML = `<div class="content-card py-2 px-3 d-flex align-items-center gap-2 small fw-semibold text-primary" style="background:#eff6ff;border-color:#bfdbfe;">
            <span class="spinner-border spinner-border-sm"></span>
            <span>Scan AI &amp; cek harga/varian internet... <span class="num-tabular">(${sec} dtk)</span></span>
        </div>`;
    };
    renderLoading();
    const timer = setInterval(renderLoading, 200);

    try {
        const prepared = await prepareScanImages(file);
        setVisualPreview(prepared.thumbDataUrl);

        const formData = new FormData();
        formData.append('image', prepared.blob, 'scan.jpg');
        formData.append('barcode', document.getElementById('barcode').value);

        const res = await fetch("{{ route('items.smart-scan') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Scan AI gagal.');

        if (data.suggested_code) document.getElementById('item_code').value = data.suggested_code;
        if (data.barcode_detected && !document.getElementById('barcode').value) document.getElementById('barcode').value = data.barcode_detected;
        if (data.name) document.getElementById('name').value = data.name;
        if (data.item_type) document.getElementById('item_type').value = data.item_type;
        if (data.category_id) document.getElementById('category_id').value = data.category_id;
        if (data.unit) document.getElementById('unit').value = data.unit;
        if (data.estimated_buy_price) document.getElementById('buy_price').value = data.estimated_buy_price;
        if (data.estimated_sell_price) document.getElementById('sell_price').value = data.estimated_sell_price;
        if (data.description) document.getElementById('description').value = data.description;
        updateMargin();
        renderVariantChips(data.variants || [], data.item_type || '');

        const totalSec = ((performance.now() - tStart) / 1000).toFixed(1);
        const sourcesText = Array.isArray(data.internet_sources) && data.internet_sources.length > 0
            ? data.internet_sources.join(', ')
            : 'AI';
        const refText = data.price_reference ? ` · ${escapeHtml(data.price_reference)}` : '';
        const mpLinks = data.marketplace_links
            ? `<div class="d-flex gap-1 flex-shrink-0">
                    <a href="${escapeHtml(data.marketplace_links.tokopedia)}" target="_blank" rel="noopener" class="btn btn-sm btn-soft py-0 px-2" style="font-size:11.5px;">Tokopedia ↗</a>
                    <a href="${escapeHtml(data.marketplace_links.shopee)}" target="_blank" rel="noopener" class="btn btn-sm btn-soft py-0 px-2" style="font-size:11.5px;">Shopee ↗</a>
               </div>`
            : '';

        statusEl.innerHTML = `<div class="content-card py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 small" style="background:#ecfdf5;border-color:#a7f3d0;">
            <div class="text-success fw-semibold">
                <i class="bi bi-check-circle-fill me-1"></i>Selesai ${totalSec} dtk
                <span class="text-secondary fw-normal">(${escapeHtml(sourcesText)}${refText})</span>
            </div>
            ${mpLinks}
        </div>`;
    } catch (err) {
        statusEl.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0">${escapeHtml(err.message)}</div>`;
    } finally {
        clearInterval(timer);
        e.target.value = '';
    }
});
</script>
@endpush
