@extends('layouts.app')

@section('title', 'Kelola Akun & Pengaturan - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Kelola Akun & Pengaturan</h2>
        <p class="text-secondary mb-0">Tambah kasir baru, atur hak akses (RBAC), ganti password aman, atau reset data.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i> Tambah Akun
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger py-2 small">
        <ul class="mb-0">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content-card mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i>Daftar Akun</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-semibold">
                            {{ $u->name }}
                            @if($u->id === auth()->id())
                                <span class="badge bg-info-subtle text-info ms-1">Anda</span>
                            @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>
                            <span class="badge {{ $u->role === 'admin' ? 'bg-primary' : 'bg-secondary' }} text-uppercase rounded-pill px-3">
                                {{ $u->role }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-warning"
                                        onclick="openEditUser('{{ route('users.update', $u) }}', '{{ addslashes($u->name) }}', '{{ $u->role }}', {{ $u->id === auth()->id() ? 'true' : 'false' }})"
                                        title="Edit / Ubah Password">
                                    <i class="bi bi-key"></i>
                                </button>
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $u) }}" method="POST"
                                          onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Zona Berbahaya: Reset Data Operasional -->
<div id="resetDataSection" class="content-card border border-danger-subtle" style="background:#fffafa;">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
        <h5 class="fw-bold text-danger mb-0">Zona Berbahaya — Reset Data Operasional</h5>
    </div>
    <p class="small text-secondary mb-3">
        Gunakan fitur ini jika ingin membersihkan data percobaan / histori lama agar sistem benar-benar mulai bersih dari nol.
        <strong>Tindakan ini permanen dan tidak bisa dibatalkan.</strong> Akun pengguna &amp; daftar kategori tetap aman.
    </p>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="d-block border rounded-3 p-3 bg-white h-100" style="cursor:pointer;">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="resetScopeChoice" id="scopeTxOnly" value="transactions_only" checked>
                    <span class="form-check-label fw-bold text-dark">1. Kosongkan Riwayat Transaksi &amp; Struk Saja</span>
                </div>
                <small class="text-secondary d-block mt-1">
                    Menghapus permanen seluruh Riwayat Mutasi Stok &amp; Riwayat Struk POS (termasuk VOID). Data Master Barang tetap utuh.
                </small>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="chkResetStock">
                    <label class="form-check-label small text-danger fw-semibold" for="chkResetStock">
                        Sekalian nolkan stok semua barang menjadi 0
                    </label>
                </div>
            </label>
        </div>
        <div class="col-md-6">
            <label class="d-block border rounded-3 p-3 bg-white h-100" style="cursor:pointer;">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="resetScopeChoice" id="scopeAllData" value="all_data">
                    <span class="form-check-label fw-bold text-danger">2. Reset Total (Riwayat + Seluruh Barang)</span>
                </div>
                <small class="text-secondary d-block mt-1">
                    Menghapus permanen seluruh Riwayat Mutasi, Struk POS, dan seluruh Data Barang (termasuk yang pernah dihapus). Mulai dari 0 total.
                </small>
            </label>
        </div>
    </div>

    <button type="button" class="btn btn-danger btn-sm fw-semibold" onclick="openResetDataModal()">
        <i class="bi bi-trash3 me-1"></i> Reset Data Sekarang...
    </button>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Akun Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Contoh: Kasir Shift Pagi">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Login <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required placeholder="Masukkan email akun">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="kasir">Kasir (POS &amp; Mutasi Stok)</option>
                        <option value="admin">Admin (Akses Penuh)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold small">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8" placeholder="Ulangi password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit & Ubah Password (Wajib Verifikasi Password Lama / Admin) -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editUserForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Akun / Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editUserName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Role <span class="text-danger">*</span></label>
                    <select name="role" id="editUserRole" class="form-select" required>
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Password Baru <small class="text-secondary">(Kosongkan jika tidak mengubah password)</small></label>
                    <input type="password" name="password" id="editNewPassword" class="form-control" minlength="8" placeholder="Minimal 8 karakter">
                </div>

                <div id="passwordVerifyWrap" class="d-none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" id="editConfirmPassword" class="form-control" minlength="8" placeholder="Ulangi password baru">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small" id="editCurrentPwdLabel">
                            Password Lama Anda <span class="text-danger">*</span>
                        </label>
                        <input type="password" name="current_password" id="editCurrentPassword" class="form-control" placeholder="Masukkan password untuk verifikasi">
                        <small class="text-secondary" id="editCurrentPwdHint">Wajib diverifikasi demi keamanan akun.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Reset Data (Proteksi Password + Ketik RESET) -->
<div class="modal fade" id="resetDataModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('system.reset-data') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="scope" id="modalResetScope">
            <input type="hidden" name="reset_stock" id="modalResetStock" value="0">

            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-octagon me-2"></i>Konfirmasi Reset Data</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 small" id="resetSummaryText"></div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Password Admin Saat Ini <span class="text-danger">*</span></label>
                    <input type="password" name="current_password" class="form-control" required placeholder="Masukkan password Admin Anda">
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold small">Ketik <code>RESET</code> untuk konfirmasi <span class="text-danger">*</span></label>
                    <input type="text" name="confirm_text" class="form-control" required autocomplete="off" placeholder="Ketik RESET (huruf besar)">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger fw-bold">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
const newPwdInput = document.getElementById('editNewPassword');
const verifyWrap = document.getElementById('passwordVerifyWrap');
const confirmPwdInput = document.getElementById('editConfirmPassword');
const currentPwdInput = document.getElementById('editCurrentPassword');

function syncPasswordVerifyFields() {
    const changing = newPwdInput.value.length > 0;
    verifyWrap.classList.toggle('d-none', !changing);
    confirmPwdInput.required = changing;
    currentPwdInput.required = changing;
}

newPwdInput.addEventListener('input', syncPasswordVerifyFields);

function openEditUser(url, name, role, isSelf) {
    document.getElementById('editUserForm').action = url;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserRole').value = role;
    newPwdInput.value = '';
    confirmPwdInput.value = '';
    currentPwdInput.value = '';
    syncPasswordVerifyFields();

    document.getElementById('editCurrentPwdLabel').innerHTML = isSelf
        ? 'Password Lama Anda <span class="text-danger">*</span>'
        : 'Password Admin Anda Saat Ini <span class="text-danger">*</span>';
    document.getElementById('editCurrentPwdHint').textContent = isSelf
        ? 'Masukkan password lama akun Anda untuk mengonfirmasi penggantian.'
        : 'Verifikasi password Admin Anda yang sedang login untuk mereset password akun ini.';

    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function openResetDataModal() {
    const scope = document.querySelector('input[name="resetScopeChoice"]:checked').value;
    const resetStock = document.getElementById('chkResetStock').checked && scope === 'transactions_only';

    document.getElementById('modalResetScope').value = scope;
    document.getElementById('modalResetStock').value = resetStock ? '1' : '0';

    const summary = document.getElementById('resetSummaryText');
    if (scope === 'all_data') {
        summary.innerHTML = '<strong>RESET TOTAL:</strong> Seluruh <u>Riwayat Mutasi Stok</u>, <u>Riwayat Struk POS</u>, dan <u>Seluruh Data Barang</u> akan dihapus permanen. Akun &amp; Kategori tetap aman.';
    } else if (resetStock) {
        summary.innerHTML = '<strong>RESET RIWAYAT + STOK 0:</strong> Seluruh <u>Riwayat Mutasi Stok</u> &amp; <u>Riwayat Struk POS</u> dihapus permanen, dan stok seluruh barang diset menjadi <strong>0</strong>.';
    } else {
        summary.innerHTML = '<strong>RESET RIWAYAT SAJA:</strong> Seluruh <u>Riwayat Mutasi Stok</u> &amp; <u>Riwayat Struk POS</u> akan dihapus permanen. Data Barang &amp; stok saat ini tetap utuh.';
    }

    new bootstrap.Modal(document.getElementById('resetDataModal')).show();
}
</script>
@endpush
