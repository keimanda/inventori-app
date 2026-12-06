@extends('layouts.app')

@section('title', 'Kasir POS - Stockify POS')

@section('content')

<style>
    .pos-tile {
        border: 1px solid var(--border);
        border-radius: 14px;
        background: #fff;
        padding: 9px;
        cursor: pointer;
        transition: transform .12s ease, border-color .15s ease, box-shadow .15s ease;
        user-select: none;
    }
    .pos-tile:hover {
        border-color: #93c5fd;
        box-shadow: 0 6px 18px rgba(26, 86, 219, 0.08);
    }
    .pos-tile:active {
        transform: scale(0.97);
    }
    .pay-pill {
        flex: 1;
        text-align: center;
        padding: 7px 6px;
        border-radius: 9px;
        border: 1px solid var(--border);
        background: #fff;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        transition: all .15s ease;
    }
    .pay-pill.active {
        background: var(--brand-soft);
        border-color: var(--brand);
        color: var(--brand);
    }
    .quick-cash-btn {
        padding: 4px 9px;
        border-radius: 7px;
        border: 1px solid var(--border);
        background: #f8fafc;
        font-size: 11.5px;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
    }
    .quick-cash-btn:hover {
        background: var(--brand-soft);
        border-color: #bfdbfe;
        color: var(--brand);
    }
</style>

<div class="page-header mb-3">
    <h1 class="page-title">Kasir POS</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('pos.history') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-receipt me-1"></i> Struk
        </a>
        <button type="button" class="btn btn-primary btn-sm" id="btnToggleScanner">
            <i class="bi bi-qr-code-scan me-1"></i> Scan
        </button>
    </div>
</div>

<div id="posScannerWrap" class="content-card mb-3 d-none">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-semibold text-primary small"><i class="bi bi-camera me-1"></i>Scanner Barcode</span>
        <button type="button" class="btn btn-sm btn-soft text-danger" id="btnStopScanner">Tutup</button>
    </div>
    <div id="posBarcodeReader" style="max-width:340px;"></div>
    <div id="posScanMsg" class="small mt-2 fw-semibold"></div>
</div>

<div id="heldCartsWrap" class="mb-3 d-none">
    <div class="d-flex align-items-center flex-wrap gap-2 p-2 px-3 rounded-3" style="background:#eff6ff;border:1px solid #bfdbfe;">
        <span class="small fw-bold text-primary"><i class="bi bi-pause-circle me-1"></i>Diparkir:</span>
        <div id="heldCartsList" class="d-flex flex-wrap gap-1"></div>
    </div>
</div>

<div class="row g-3">
    <!-- Katalog Produk (Moka-style Search + Category Chips + Product Tiles) -->
    <div class="col-lg-7 col-xl-8">
        <div class="content-card">
            <div class="input-group mb-2">
                <span class="input-group-text bg-white border-end-0" style="border-radius:10px 0 0 10px;border-color:#dce3ee;">
                    <i class="bi bi-search text-secondary"></i>
                </span>
                <input type="text" id="posSearch" class="form-control border-start-0 ps-0"
                       style="border-radius:0 10px 10px 0;"
                       placeholder="Cari produk atau scan barcode...">
            </div>

            <!-- Category Pills (Horizontal Scroll) -->
            <div class="scroll-x-clean mb-3" id="posCategoryPills">
                <button type="button" class="pill-chip active" data-cat="">Semua</button>
                @foreach($categories as $cat)
                    <button type="button" class="pill-chip" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
                @endforeach
            </div>

            <div class="row g-2" id="posCatalog" style="max-height:64vh;overflow-y:auto;">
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
                    <div class="col-6 col-sm-4 col-xl-3 pos-item-card"
                         data-name="{{ strtolower($item->name . ' ' . $item->item_code . ' ' . $item->barcode . ' ' . $item->item_type) }}"
                         data-category="{{ $item->category_id }}">
                        <div class="pos-tile h-100 d-flex flex-column justify-content-between"
                             data-item="{{ $itemJson }}"
                             onclick="addToCart(JSON.parse(this.dataset.item))">
                            <div>
                                @if($item->image_data)
                                    <img src="{{ $item->image_data }}" alt="{{ $item->name }}"
                                         class="w-100 rounded-3 mb-2 border" style="height:92px;object-fit:cover;">
                                @else
                                    <div class="w-100 rounded-3 mb-2 d-flex align-items-center justify-content-center text-secondary"
                                         style="height:92px;background:#f8fafc;">
                                        <i class="bi bi-box-seam fs-3 opacity-50"></i>
                                    </div>
                                @endif
                                <div class="fw-semibold small text-truncate" title="{{ $item->name }}">{{ $item->name }}</div>
                                @if($item->item_type)
                                    <div class="text-secondary text-truncate" style="font-size:11px;">{{ $item->item_type }}</div>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                                <span class="fw-bold text-primary num-tabular" style="font-size:12.5px;">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                                <span class="badge {{ $item->stock <= $item->minimum_stock ? 'badge-stock-low' : 'bg-light text-secondary border' }} num-tabular" style="font-size:10.5px;">{{ $item->stock }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-secondary py-5 small">
                        Belum ada produk dengan stok tersedia.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Keranjang & Pembayaran -->
    <div class="col-lg-5 col-xl-4" id="cartSection">
        <div class="content-card position-sticky" style="top:72px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-bag text-primary me-1"></i>Pesanan</h6>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-soft" id="btnHoldCart" title="Parkir antrean">
                        <i class="bi bi-pause-circle"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-soft text-danger" id="btnClearCart" title="Kosongkan">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>

            <div id="cartList" class="mb-3" style="max-height:28vh;overflow-y:auto;">
                <p class="text-center text-secondary small py-4 mb-0">Belum ada item dipilih.</p>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between small text-secondary mb-1">
                    <span>Subtotal</span>
                    <span class="num-tabular" id="cartSubtotalText">Rp 0</span>
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="small text-secondary">Diskon (Rp)</span>
                    <input type="number" id="discountAmount" class="form-control form-control-sm text-end num-tabular" style="max-width:130px;" min="0" value="0">
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                    <span class="fw-bold">Total</span>
                    <span class="fs-5 fw-bold text-primary num-tabular" id="cartTotalText">Rp 0</span>
                </div>

                <!-- Payment Method Pills -->
                <input type="hidden" id="paymentMethod" value="tunai">
                <div class="d-flex gap-1 mb-3" id="paymentPills">
                    <button type="button" class="pay-pill active" data-method="tunai">Tunai</button>
                    <button type="button" class="pay-pill" data-method="qris">QRIS</button>
                    <button type="button" class="pay-pill" data-method="debit">Debit</button>
                    <button type="button" class="pay-pill" data-method="transfer">Transfer</button>
                </div>

                <div class="mb-2" id="cashInputGroup">
                    <label for="paidAmount" class="form-label mb-1">Uang Diterima</label>
                    <input type="number" id="paidAmount" class="form-control form-control-sm num-tabular mb-2" min="0" value="0">
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="quick-cash-btn" onclick="setExactCash()">Uang Pas</button>
                        <button type="button" class="quick-cash-btn" onclick="setQuickCash(10000)">10rb</button>
                        <button type="button" class="quick-cash-btn" onclick="setQuickCash(20000)">20rb</button>
                        <button type="button" class="quick-cash-btn" onclick="setQuickCash(50000)">50rb</button>
                        <button type="button" class="quick-cash-btn" onclick="setQuickCash(100000)">100rb</button>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary">Kembalian</span>
                        <strong class="text-success num-tabular" id="changeText">Rp 0</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <input type="text" id="posNotes" class="form-control form-control-sm" placeholder="Catatan (opsional)">
                </div>

                <div id="checkoutAlert" class="alert alert-danger py-2 px-3 small d-none"></div>

                <button type="button" id="btnCheckout" class="btn btn-primary w-100 py-2 fw-bold" disabled>
                    Bayar &amp; Struk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Floating Mobile Cart Bar -->
<div id="mobileCartBar" class="d-none d-lg-none position-fixed start-0 end-0 px-3" style="bottom:74px;z-index:1025;">
    <a href="#cartSection" class="btn btn-primary w-100 shadow rounded-pill d-flex justify-content-between align-items-center py-2 px-3 fw-bold">
        <span><i class="bi bi-bag me-1"></i> <span id="mobileCartCount">0</span> item</span>
        <span class="num-tabular" id="mobileCartTotal">Rp 0 →</span>
    </a>
</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
let cart = [];
let activeCategory = '';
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
    if (nextQty <= 0) cart.splice(idx, 1);
    else if (nextQty <= cart[idx].stock) cart[idx].qty = nextQty;
    renderCart();
}

function getCartSubtotal() {
    return cart.reduce((sum, c) => sum + (c.price * c.qty), 0);
}
function getDiscount() {
    const sub = getCartSubtotal();
    return Math.min(Math.max(0, Number(document.getElementById('discountAmount').value || 0)), sub);
}
function getCartTotal() {
    return Math.max(0, getCartSubtotal() - getDiscount());
}
function updateChange() {
    const diff = Math.max(0, Number(document.getElementById('paidAmount').value || 0) - getCartTotal());
    document.getElementById('changeText').textContent = fmtRp(diff);
}
function setExactCash() {
    document.getElementById('paidAmount').value = getCartTotal();
    updateChange();
}
function setQuickCash(amount) {
    document.getElementById('paidAmount').value = amount;
    updateChange();
}

function renderCart() {
    const listEl = document.getElementById('cartList');
    const subtotal = getCartSubtotal();
    const total = getCartTotal();
    const totalQty = cart.reduce((s, c) => s + c.qty, 0);

    document.getElementById('cartSubtotalText').textContent = fmtRp(subtotal);
    document.getElementById('cartTotalText').textContent = fmtRp(total);
    document.getElementById('btnCheckout').disabled = cart.length === 0;

    const mobileBar = document.getElementById('mobileCartBar');
    if (totalQty > 0) {
        mobileBar.classList.remove('d-none');
        document.getElementById('mobileCartCount').textContent = totalQty;
        document.getElementById('mobileCartTotal').textContent = fmtRp(total) + ' →';
    } else {
        mobileBar.classList.add('d-none');
    }

    if (cart.length === 0) {
        listEl.innerHTML = '<p class="text-center text-secondary small py-4 mb-0">Belum ada item dipilih.</p>';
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
                <small class="text-secondary num-tabular">${fmtRp(c.price)} × ${c.qty}</small>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-soft px-2 py-0" onclick="updateQty(${c.id}, -1)">-</button>
                <span class="px-1 fw-bold small num-tabular">${c.qty}</span>
                <button type="button" class="btn btn-sm btn-soft px-2 py-0" onclick="updateQty(${c.id}, 1)">+</button>
            </div>
        </div>
    `).join('');
}

// Category Pills
document.querySelectorAll('#posCategoryPills .pill-chip').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#posCategoryPills .pill-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCategory = btn.dataset.cat;
        filterCatalog();
    });
});

// Payment Pills
document.querySelectorAll('#paymentPills .pay-pill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#paymentPills .pay-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const method = btn.dataset.method;
        document.getElementById('paymentMethod').value = method;
        document.getElementById('cashInputGroup').classList.toggle('d-none', method !== 'tunai');
        if (method !== 'tunai') {
            document.getElementById('paidAmount').value = getCartTotal();
            updateChange();
        }
    });
});

// Hold Cart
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
    if (held.length === 0) { wrap.classList.add('d-none'); return; }
    wrap.classList.remove('d-none');
    container.innerHTML = held.map((h, idx) => `
        <button type="button" class="btn btn-sm btn-primary py-0 px-2" onclick="restoreHeldCart(${idx})">
            <i class="bi bi-play-fill"></i> ${h.label} (${h.items.length})
        </button>
    `).join('');
}
function restoreHeldCart(idx) {
    const held = loadHeldCarts();
    if (!held[idx]) return;
    if (cart.length > 0 && !confirm('Ganti pesanan saat ini?')) return;
    cart = held[idx].items;
    document.getElementById('posNotes').value = held[idx].notes || '';
    held.splice(idx, 1);
    saveHeldCarts(held);
    renderCart();
}
document.getElementById('btnHoldCart').addEventListener('click', () => {
    if (cart.length === 0) return;
    const held = loadHeldCarts();
    const label = document.getElementById('posNotes').value.trim() || ('#' + (held.length + 1));
    held.push({ label, items: cart, notes: document.getElementById('posNotes').value });
    cart = [];
    document.getElementById('posNotes').value = '';
    saveHeldCarts(held);
    renderCart();
});
renderHeldCarts();

document.getElementById('btnClearCart').addEventListener('click', () => { cart = []; renderCart(); });
document.getElementById('discountAmount').addEventListener('input', () => {
    const total = getCartTotal();
    document.getElementById('cartTotalText').textContent = fmtRp(total);
    document.getElementById('mobileCartTotal').textContent = fmtRp(total) + ' →';
    document.getElementById('paidAmount').value = total;
    updateChange();
});
document.getElementById('paidAmount').addEventListener('input', updateChange);

function filterCatalog() {
    const q = document.getElementById('posSearch').value.trim().toLowerCase();
    document.querySelectorAll('.pos-item-card').forEach(el => {
        const matchText = el.dataset.name.includes(q);
        const matchCat = !activeCategory || el.dataset.category === activeCategory;
        el.classList.toggle('d-none', !(matchText && matchCat));
    });
}
document.getElementById('posSearch').addEventListener('input', filterCatalog);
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
        const res = await fetch(`{{ url('/pos/lookup') }}/${encodeURIComponent(code)}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!res.ok || !data.found) { alert(data.message || 'Barang tidak ditemukan.'); return; }
        const i = data.item;
        if (i.stock <= 0) { alert(`Stok ${i.name} habis!`); return; }
        addToCart({ id: i.id, code: i.item_code, name: i.name, type: i.item_type, price: i.sell_price, stock: i.stock, unit: i.unit });
    } catch { alert('Gagal membaca barcode.'); }
}

let posQr = null;
const scannerWrap = document.getElementById('posScannerWrap');
const scanMsg = document.getElementById('posScanMsg');

document.getElementById('btnToggleScanner').addEventListener('click', async () => {
    if (posQr) return;
    scannerWrap.classList.remove('d-none');
    scanMsg.textContent = 'Menyalakan kamera...';
    posQr = new Html5Qrcode('posBarcodeReader');
    let lastCode = '', lastTime = 0;
    try {
        await posQr.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 120 } },
            async (decoded) => {
                const now = Date.now();
                if (decoded === lastCode && now - lastTime < 2000) return;
                lastCode = decoded; lastTime = now;
                scanMsg.className = 'small mt-2 fw-semibold text-success';
                scanMsg.textContent = `Terbaca: ${decoded}`;
                await lookupAndAdd(decoded);
            }
        );
    } catch {
        scanMsg.className = 'small mt-2 fw-semibold text-danger';
        scanMsg.textContent = 'Kamera tidak tersedia.';
    }
});

document.getElementById('btnStopScanner').addEventListener('click', async () => {
    if (posQr) { try { await posQr.stop(); } catch {} posQr = null; }
    scannerWrap.classList.add('d-none');
});

document.getElementById('btnCheckout').addEventListener('click', async () => {
    const alertEl = document.getElementById('checkoutAlert');
    const btn = document.getElementById('btnCheckout');
    alertEl.classList.add('d-none');
    btn.disabled = true;
    btn.textContent = 'Memproses...';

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
        if (!res.ok) throw new Error(data.message || 'Transaksi gagal.');
        window.location.href = data.receipt_url;
    } catch (err) {
        alertEl.textContent = err.message;
        alertEl.classList.remove('d-none');
        btn.disabled = false;
        btn.textContent = 'Bayar & Struk';
    }
});
</script>
@endpush
