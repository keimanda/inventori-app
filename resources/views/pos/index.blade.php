@extends('layouts.app')

@section('title', 'Kasir POS - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h2 class="fw-bold mb-0">Kasir POS</h2>
        <small class="text-secondary">Tap produk atau scan barcode untuk memasukkan ke keranjang.</small>
    </div>
    <button type="button" class="btn btn-primary btn-sm" id="btnToggleScanner">
        <i class="bi bi-qr-code-scan me-1"></i> Scan Barcode Kamera
    </button>
</div>

<div id="posScannerWrap" class="content-card mb-3 d-none">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-semibold text-primary small"><i class="bi bi-camera me-1"></i>Arahkan kamera ke barcode barang</span>
        <button type="button" class="btn btn-sm btn-outline-danger" id="btnStopScanner">Tutup</button>
    </div>
    <div id="posBarcodeReader" style="max-width:340px;"></div>
    <div id="posScanMsg" class="small mt-2 fw-semibold"></div>
</div>

<div class="row g-3">
    <!-- Katalog Produk -->
    <div class="col-lg-7">
        <div class="content-card">
            <div class="row g-2 mb-3">
                <div class="col-sm-7">
                    <input type="text" id="posSearch" class="form-control"
                           placeholder="Cari nama, kode, atau scan USB scanner...">
                </div>
                <div class="col-sm-5">
                    <select id="posCategoryFilter" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-2" id="posCatalog" style="max-height:65vh;overflow-y:auto;">
                @forelse($items as $item)
                    @php
                        $itemJson = json_encode([
                            'id' => $item->id,
                            'code' => $item->item_code,
                            'name' => $item->name,
                            'type' => $item->item_type,
                            'price' => $item->sell_price,
                            'stock' => $item->stock,
                            'unit' => $item->unit,
                        ]);
                    @endphp
                    <div class="col-6 col-md-4 pos-item-card"
                         data-name="{{ strtolower($item->name . ' ' . $item->item_code . ' ' . $item->barcode . ' ' . $item->item_type) }}"
                         data-category="{{ $item->category_id }}">
                        <div class="border rounded-4 p-2 h-100 d-flex flex-column justify-content-between bg-white"
                             style="cursor:pointer;transition:.15s;"
                             data-item="{{ $itemJson }}"
                             onclick="addToCart(JSON.parse(this.dataset.item))">
                            <div>
                                @if($item->image_data)
                                    <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                                         class="w-100 rounded-3 mb-2 border" style="height:95px;object-fit:cover;">
                                @else
                                    <div class="w-100 rounded-3 mb-2 bg-light d-flex align-items-center justify-content-center text-secondary"
                                         style="height:95px;">
                                        <i class="bi bi-box-seam fs-2"></i>
                                    </div>
                                @endif
                                <div class="fw-semibold small text-truncate" title="{{ $item->name }}">{{ $item->name }}</div>
                                @if($item->item_type)
                                    <div class="text-secondary text-truncate" style="font-size:11px;">{{ $item->item_type }}</div>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                                <span class="fw-bold text-primary small">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                                <span class="badge bg-light text-dark border" style="font-size:11px;">{{ $item->stock }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-secondary py-5">
                        Belum ada barang dengan stok tersedia.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Keranjang Belanja & Pembayaran -->
    <div class="col-lg-5">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-cart3 text-primary me-2"></i>Keranjang</h5>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnClearCart">Kosongkan</button>
            </div>

            <div id="cartList" class="mb-3" style="max-height:32vh;overflow-y:auto;">
                <p class="text-center text-secondary small py-4 mb-0">Keranjang masih kosong.</p>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-secondary fw-semibold">Total Belanja</span>
                    <h4 class="fw-bold text-primary mb-0" id="cartTotalText">Rp 0</h4>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Metode Pembayaran</label>
                    <select id="paymentMethod" class="form-select form-select-sm">
                        <option value="tunai">Tunai (Cash)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="mb-2" id="cashInputGroup">
                    <label class="form-label small fw-semibold mb-1">Uang Diterima (Rp)</label>
                    <input type="number" id="paidAmount" class="form-control form-control-sm" min="0" value="0">
                    <div class="d-flex justify-content-between small mt-1">
                        <span class="text-secondary">Kembalian:</span>
                        <strong class="text-success" id="changeText">Rp 0</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <input type="text" id="posNotes" class="form-control form-control-sm" placeholder="Catatan struk (opsional)">
                </div>

                <div id="checkoutAlert" class="alert alert-danger py-2 small d-none"></div>

                <button type="button" id="btnCheckout" class="btn btn-primary w-100 py-2 fw-bold" disabled>
                    <i class="bi bi-receipt me-1"></i> Bayar & Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
let cart = [];
const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

function addToCart(item) {
    const existing = cart.find(c => c.id === item.id);
    if (existing) {
        if (existing.qty >= item.stock) {
            alert(`Stok maksimal ${item.name} hanya ${item.stock} ${item.unit}.`);
            return;
        }
        existing.qty += 1;
    } else {
        cart.push({ ...item, qty: 1 });
    }
    renderCart();
}

function updateQty(id, delta) {
    const idx = cart.findIndex(c => c.id === id);
    if (idx === -1) return;
    const nextQty = cart[idx].qty + delta;
    if (nextQty <= 0) {
        cart.splice(idx, 1);
    } else if (nextQty <= cart[idx].stock) {
        cart[idx].qty = nextQty;
    }
    renderCart();
}

function getCartTotal() {
    return cart.reduce((sum, c) => sum + (c.price * c.qty), 0);
}

function updateChange() {
    const total = getCartTotal();
    const paid = Number(document.getElementById('paidAmount').value || 0);
    const diff = Math.max(0, paid - total);
    document.getElementById('changeText').textContent = fmtRp(diff);
}

function renderCart() {
    const listEl = document.getElementById('cartList');
    const total = getCartTotal();
    document.getElementById('cartTotalText').textContent = fmtRp(total);
    document.getElementById('btnCheckout').disabled = cart.length === 0;

    if (cart.length === 0) {
        listEl.innerHTML = '<p class="text-center text-secondary small py-4 mb-0">Keranjang masih kosong.</p>';
        document.getElementById('paidAmount').value = 0;
        updateChange();
        return;
    }

    if (Number(document.getElementById('paidAmount').value) < total) {
        document.getElementById('paidAmount').value = total;
    }
    updateChange();

    listEl.innerHTML = cart.map(c => `
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom gap-2">
            <div class="text-truncate">
                <div class="fw-semibold small text-truncate">${c.name}</div>
                <small class="text-secondary">${fmtRp(c.price)} × ${c.qty}</small>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-light border px-2 py-0" onclick="updateQty(${c.id}, -1)">-</button>
                <span class="px-1 fw-bold small">${c.qty}</span>
                <button type="button" class="btn btn-sm btn-light border px-2 py-0" onclick="updateQty(${c.id}, 1)">+</button>
            </div>
        </div>
    `).join('');
}

document.getElementById('btnClearCart').addEventListener('click', () => {
    cart = [];
    renderCart();
});

document.getElementById('paidAmount').addEventListener('input', updateChange);
document.getElementById('paymentMethod').addEventListener('change', (e) => {
    document.getElementById('cashInputGroup').classList.toggle('d-none', e.target.value !== 'tunai');
});

// Filter katalog instan
function filterCatalog() {
    const q = document.getElementById('posSearch').value.trim().toLowerCase();
    const cat = document.getElementById('posCategoryFilter').value;
    document.querySelectorAll('.pos-item-card').forEach(el => {
        const matchText = el.dataset.name.includes(q);
        const matchCat = !cat || el.dataset.category === cat;
        el.classList.toggle('d-none', !(matchText && matchCat));
    });
}
document.getElementById('posSearch').addEventListener('input', filterCatalog);
document.getElementById('posCategoryFilter').addEventListener('change', filterCatalog);

// Enter di kotak search -> cek langsung barcode (mendukung USB Barcode Scanner)
document.getElementById('posSearch').addEventListener('keydown', async (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = e.target.value.trim();
    if (!code) return;
    await lookupAndAdd(code);
    e.target.value = '';
    filterCatalog();
});

async function lookupAndAdd(code) {
    try {
        const res = await fetch(`{{ url('/pos/lookup') }}/${encodeURIComponent(code)}`, {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (!res.ok || !data.found) {
            alert(data.message || 'Barang tidak ditemukan.');
            return;
        }
        const i = data.item;
        if (i.stock <= 0) {
            alert(`Stok ${i.name} habis!`);
            return;
        }
        addToCart({ id: i.id, code: i.item_code, name: i.name, type: i.item_type, price: i.sell_price, stock: i.stock, unit: i.unit });
    } catch (err) {
        alert('Gagal membaca barcode.');
    }
}

// Scanner Kamera Kasir
let posQr = null;
const scannerWrap = document.getElementById('posScannerWrap');
const scanMsg = document.getElementById('posScanMsg');

document.getElementById('btnToggleScanner').addEventListener('click', async () => {
    scannerWrap.classList.remove('d-none');
    scanMsg.textContent = 'Menyalakan kamera...';
    posQr = new Html5Qrcode('posBarcodeReader');
    let lastCode = '';
    let lastTime = 0;

    try {
        await posQr.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 120 } },
            async (decoded) => {
                const now = Date.now();
                if (decoded === lastCode && now - lastTime < 2000) return;
                lastCode = decoded;
                lastTime = now;
                scanMsg.className = 'small mt-2 fw-semibold text-success';
                scanMsg.textContent = `Terbaca: ${decoded}`;
                await lookupAndAdd(decoded);
            }
        );
    } catch (err) {
        scanMsg.className = 'small mt-2 fw-semibold text-danger';
        scanMsg.textContent = 'Kamera tidak tersedia. Pastikan izin kamera aktif.';
    }
});

document.getElementById('btnStopScanner').addEventListener('click', async () => {
    if (posQr) {
        try { await posQr.stop(); } catch (e) {}
    }
    scannerWrap.classList.add('d-none');
});

// Checkout ke Backend
document.getElementById('btnCheckout').addEventListener('click', async () => {
    const alertEl = document.getElementById('checkoutAlert');
    const btn = document.getElementById('btnCheckout');
    alertEl.classList.add('d-none');
    btn.disabled = true;
    btn.innerHTML = 'Memproses pembayaran...';

    try {
        const res = await fetch("{{ route('pos.checkout') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                items: cart.map(c => ({ item_id: c.id, quantity: c.qty })),
                payment_method: document.getElementById('paymentMethod').value,
                paid_amount: Number(document.getElementById('paidAmount').value || 0),
                notes: document.getElementById('posNotes').value
            })
        });

        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal memproses transaksi.');

        window.location.href = data.receipt_url;
    } catch (err) {
        alertEl.textContent = err.message;
        alertEl.classList.remove('d-none');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-receipt me-1"></i> Bayar & Cetak Struk';
    }
});
</script>
@endpush