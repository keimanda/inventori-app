@extends('layouts.app')

@section('title', 'Kasir POS - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h2 class="fw-bold mb-0">Kasir POS</h2>
        <small class="text-secondary">Tap produk atau scan barcode untuk masuk keranjang.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pos.history') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-receipt me-1"></i> Riwayat Struk
        </a>
        <button type="button" class="btn btn-primary btn-sm" id="btnToggleScanner">
            <i class="bi bi-qr-code-scan me-1"></i> Scan Kamera
        </button>
    </div>
</div>

<div id="posScannerWrap" class="content-card mb-3 d-none">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-semibold text-primary small"><i class="bi bi-camera me-1"></i>Arahkan kamera ke barcode barang</span>
        <button type="button" class="btn btn-sm btn-outline-danger" id="btnStopScanner">Tutup Kamera</button>
    </div>
    <div id="posBarcodeReader" style="max-width:340px;"></div>
    <div id="posScanMsg" class="small mt-2 fw-semibold"></div>
</div>

<!-- Antrean Diparkir (Hold Cart) -->
<div id="heldCartsWrap" class="mb-3 d-none">
    <div class="alert alert-info py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0">
        <span class="small fw-semibold"><i class="bi bi-pause-circle me-1"></i>Antrean Diparkir:</span>
        <div id="heldCartsList" class="d-flex flex-wrap gap-2"></div>
    </div>
</div>

<div class="row g-3">
    <!-- Katalog Produk -->
    <div class="col-lg-7">
        <div class="content-card">
            <div class="row g-2 mb-3">
                <div class="col-sm-7">
                    <input type="text" id="posSearch" class="form-control"
                           placeholder="Cari nama / kode / barcode...">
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
    <div class="col-lg-5" id="cartSection">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-cart3 text-primary me-2"></i>Keranjang</h5>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-warning" id="btnHoldCart" title="Parkir antrean sementara">
                        <i class="bi bi-pause-circle"></i> Parkir
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="btnClearCart">Kosongkan</button>
                </div>
            </div>

            <div id="cartList" class="mb-3" style="max-height:30vh;overflow-y:auto;">
                <p class="text-center text-secondary small py-4 mb-0">Keranjang masih kosong.</p>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between small text-secondary mb-1">
                    <span>Subtotal</span>
                    <span id="cartSubtotalText">Rp 0</span>
                </div>

                <div class="row g-2 align-items-center mb-2">
                    <div class="col-5">
                        <label for="discountAmount" class="form-label small fw-semibold mb-0">Diskon (Rp)</label>
                    </div>
                    <div class="col-7">
                        <input type="number" id="discountAmount" class="form-control form-control-sm text-end" min="0" value="0">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 pt-1 border-top">
                    <span class="text-dark fw-bold">Total Bayar</span>
                    <h4 class="fw-bold text-primary mb-0" id="cartTotalText">Rp 0</h4>
                </div>

                <div class="mb-2">
                    <label for="paymentMethod" class="form-label small fw-semibold mb-1">Metode Pembayaran</label>
                    <select id="paymentMethod" class="form-select form-select-sm">
                        <option value="tunai">Tunai (Cash)</option>
                        <option value="qris">QRIS</option>
                        <option value="debit">Kartu Debit / EDC</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="mb-2" id="cashInputGroup">
                    <label for="paidAmount" class="form-label small fw-semibold mb-1">Uang Diterima (Rp)</label>
                    <input type="number" id="paidAmount" class="form-control form-control-sm" min="0" value="0">
                    <div class="d-flex justify-content-between small mt-1">
                        <span class="text-secondary">Kembalian:</span>
                        <strong class="text-success" id="changeText">Rp 0</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <input type="text" id="posNotes" class="form-control form-control-sm" placeholder="Catatan struk / nama pembeli (opsional)">
                </div>

                <div id="checkoutAlert" class="alert alert-danger py-2 small d-none"></div>

                <button type="button" id="btnCheckout" class="btn btn-primary w-100 py-2 fw-bold" disabled>
                    <i class="bi bi-receipt me-1"></i> Bayar & Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Floating Bar Keranjang Khusus Mobile/Tablet -->
<div id="mobileCartBar" class="d-none d-lg-none position-fixed start-0 end-0 px-3" style="bottom:76px;z-index:1025;">
    <a href="#cartSection" class="btn btn-primary w-100 shadow rounded-pill d-flex justify-content-between align-items-center py-2 px-3 fw-semibold">
        <span><i class="bi bi-cart3 me-1"></i> <span id="mobileCartCount">0</span> item</span>
        <span id="mobileCartTotal">Rp 0 · Bayar →</span>
    </a>
</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
let cart = [];
const HOLD_KEY = 'stockify_held_carts_v1';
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

function getCartSubtotal() {
    return cart.reduce((sum, c) => sum + (c.price * c.qty), 0);
}

function getDiscount() {
    const sub = getCartSubtotal();
    const raw = Math.max(0, Number(document.getElementById('discountAmount').value || 0));
    return Math.min(raw, sub);
}

function getCartTotal() {
    return Math.max(0, getCartSubtotal() - getDiscount());
}

function updateChange() {
    const total = getCartTotal();
    const paid = Number(document.getElementById('paidAmount').value || 0);
    const diff = Math.max(0, paid - total);
    document.getElementById('changeText').textContent = fmtRp(diff);
}

function renderCart() {
    const listEl = document.getElementById('cartList');
    const subtotal = getCartSubtotal();
    const total = getCartTotal();
    const totalQty = cart.reduce((s, c) => s + c.qty, 0);

    document.getElementById('cartSubtotalText').textContent = fmtRp(subtotal);
    document.getElementById('cartTotalText').textContent = fmtRp(total);
    document.getElementById('btnCheckout').disabled = cart.length === 0;

    // Floating bar mobile
    const mobileBar = document.getElementById('mobileCartBar');
    if (totalQty > 0) {
        mobileBar.classList.remove('d-none');
        document.getElementById('mobileCartCount').textContent = totalQty;
        document.getElementById('mobileCartTotal').textContent = fmtRp(total) + ' · Bayar →';
    } else {
        mobileBar.classList.add('d-none');
    }

    if (cart.length === 0) {
        listEl.innerHTML = '<p class="text-center text-secondary small py-4 mb-0">Keranjang masih kosong.</p>';
        document.getElementById('discountAmount').value = 0;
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

// Hold / Parkir Keranjang (disimpan lokal per perangkat kasir)
function loadHeldCarts() {
    try { return JSON.parse(localStorage.getItem(HOLD_KEY) || '[]'); } catch { return []; }
}
function saveHeldCarts(list) {
    localStorage.setItem(HOLD_KEY, JSON.stringify(list));
    renderHeldCarts();
}
function renderHeldCarts() {
    const held = loadHeldCarts();
    const wrap = document.getElementById('heldCartsWrap');
    const container = document.getElementById('heldCartsList');
    if (held.length === 0) {
        wrap.classList.add('d-none');
        return;
    }
    wrap.classList.remove('d-none');
    container.innerHTML = held.map((h, idx) => `
        <button type="button" class="btn btn-sm btn-primary py-0 px-2" onclick="restoreHeldCart(${idx})">
            <i class="bi bi-play-fill"></i> ${h.label} (${h.items.length} item)
        </button>
    `).join('');
}
function restoreHeldCart(idx) {
    const held = loadHeldCarts();
    if (!held[idx]) return;
    if (cart.length > 0 && !confirm('Ganti keranjang saat ini dengan antrean yang diparkir?')) return;
    cart = held[idx].items;
    document.getElementById('posNotes').value = held[idx].notes || '';
    held.splice(idx, 1);
    saveHeldCarts(held);
    renderCart();
}
document.getElementById('btnHoldCart').addEventListener('click', () => {
    if (cart.length === 0) return;
    const held = loadHeldCarts();
    const label = document.getElementById('posNotes').value.trim() || ('Antrean #' + (held.length + 1));
    held.push({ label, items: cart, notes: document.getElementById('posNotes').value });
    cart = [];
    document.getElementById('posNotes').value = '';
    saveHeldCarts(held);
    renderCart();
});
renderHeldCarts();

document.getElementById('btnClearCart').addEventListener('click', () => {
    cart = [];
    renderCart();
});

document.getElementById('discountAmount').addEventListener('input', () => {
    const total = getCartTotal();
    document.getElementById('cartTotalText').textContent = fmtRp(total);
    document.getElementById('paidAmount').value = total;
    updateChange();
});

document.getElementById('paidAmount').addEventListener('input', updateChange);
document.getElementById('paymentMethod').addEventListener('change', (e) => {
    document.getElementById('cashInputGroup').classList.toggle('d-none', e.target.value !== 'tunai');
});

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
        posQr = null;
    }
    scannerWrap.classList.add('d-none');
});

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
                discount_amount: getDiscount(),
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