@extends('layouts.app')

@section('title', 'Akun & Sistem - Stockify POS')

@section('content')

<div class="page-header">
    <h1 class="page-title">Akun &amp; Sistem</h1>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah Akun
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger py-2 px-3 small">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    @php
                        $uInit = collect(explode(' ', trim($u->name)))->filter()->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar flex-shrink-0" style="width:32px;height:32px;font-size:11px;{{ $u->role === 'kasir' ? 'background:#64748b;' : '' }}">
                                    {{ $uInit ?: 'U' }}
                                </div>
                                <div class="fw-semibold">
                                    {{ $u->name }}
                                    @if($u->id === auth()->id())
                                        <span class="badge bg-primary-subtle text-primary ms-1" style="font-size:10px;">Anda</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-secondary">{{ $u->email }}</td>
                        <td>
                            <span class="badge {{ $u->role === 'admin' ? 'bg-primary-subtle text-primary' : 'bg-light text-secondary border' }} text-uppercase rounded-pill px-3">
                                {{ $u->role }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-soft"
                                        onclick="openEditUser('{{ route('users.update', $u) }}', '{{ addslashes($u->name) }}', '{{ $u->role }}', {{ $u->id === auth()->id() ? 'true' : 'false' }})"
                                        title="Edit / Password">
                                    <i class="bi bi-key"></i>
                                </button>
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $u) }}" method="POST"
                                          onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft text-danger" title="Hapus">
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

<!-- Reset Data Sederhana & Minimalis -->
<div id="resetDataSection" class="content-card d-flex justify-content-between align-items-center flex-wrap gap-3" style="border-color:#fecaca;">
    <div class="d-flex align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2">
            <div class="kpi-icon" style="background:#fef2f2;color:#dc2626;width:36px;height:36px;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <div>
                <div class="fw-bold" style="font-size:14px;">Reset Data</div>
                <small class="text-secondary">Akun &amp; kategori tetap aman</small>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm" role="group">
                <input type="radio" class="btn-check" name="resetScopeChoice" id="scopeTxOnly" value="transactions_only" checked>
                <label class="btn btn-outline-secondary" for="scopeTxOnly">Riwayat Saja</label>

                <input type="radio" class="btn-check" name="resetScopeChoice" id="scopeAllData" value="all_data">
                <label class="btn btn-outline-danger" for="scopeAllData">Riwayat + Produk</label>
            </div>

            <div class="form-check form-switch m-0 ms-1" id="resetStockSwitchWrap">
                <input class="form-check-input" type="checkbox" id="chkResetStock">
                <label class="form-check-label small text-secondary" for="chkResetStock">Nolkan stok</label>
            </div>
        </div>
    </div>

    <button type="button" class="btn btn-danger btn-sm" onclick="openResetDataModal()">
        <i class="bi bi-trash3 me-1"></i> Reset
    </button>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold mb-0">Tambah Akun</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Nama pengguna">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required placeholder="Masukkan email">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
                </div>
                <div class="mb-0">
                    <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8" placeholder="Ulangi password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit & Ubah Password -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editUserForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold mb-0">Edit Akun</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editUserName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" id="editUserRole" class="form-select" required>
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <hr class="my-3">

                <div class="mb-3">
                    <label class="form-label">Password Baru <span class="text-secondary fw-normal">(opsional)</span></label>
                    <input type="password" name="password" id="editNewPassword" class="form-control" minlength="8" placeholder="Minimal 8 karakter">
                </div>

                <div id="passwordVerifyWrap" class="d-none">
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" id="editConfirmPassword" class="form-control" minlength="8" placeholder="Ulangi password baru">
                    </div>
                    <div class="mb-0">
                        <label class="form-label" id="editCurrentPwdLabel">Password Lama <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" id="editCurrentPassword" class="form-control" placeholder="Masukkan password verifikasi">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Reset Data -->
<div class="modal fade" id="resetDataModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form action="{{ route('system.reset-data') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="scope" id="modalResetScope">
            <input type="hidden" name="reset_stock" id="modalResetStock" value="0">

            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Konfirmasi Reset</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-danger fw-semibold mb-3" id="resetSummaryText"></div>

                <div class="mb-3">
                    <label class="form-label">Password Admin <span class="text-danger">*</span></label>
                    <input type="password" name="current_password" class="form-control" required placeholder="Password saat ini">
                </div>

                <div class="mb-0">
                    <label class="form-label">Ketik <code>RESET</code> <span class="text-danger">*</span></label>
                    <input type="text" name="confirm_text" class="form-control" required autocomplete="off" placeholder="RESET">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Hapus Permanen</button>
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

document.querySelectorAll('input[name="resetScopeChoice"]').forEach(r => {
    r.addEventListener('change', () => {
        document.getElementById('resetStockSwitchWrap').classList.toggle('d-none', r.value === 'all_data');
    });
});

function openEditUser(url, name, role, isSelf) {
    document.getElementById('editUserForm').action = url;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserRole').value = role;
    newPwdInput.value = '';
    confirmPwdInput.value = '';
    currentPwdInput.value = '';
    syncPasswordVerifyFields();

    document.getElementById('editCurrentPwdLabel').innerHTML = isSelf
        ? 'Password Lama <span class="text-danger">*</span>'
        : 'Password Admin Anda <span class="text-danger">*</span>';

    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function openResetDataModal() {
    const scope = document.querySelector('input[name="resetScopeChoice"]:checked').value;
    const resetStock = document.getElementById('chkResetStock').checked && scope === 'transactions_only';

    document.getElementById('modalResetScope').value = scope;
    document.getElementById('modalResetStock').value = resetStock ? '1' : '0';

    const summary = document.getElementById('resetSummaryText');
    if (scope === 'all_data') {
        summary.textContent = 'Hapus permanen seluruh Riwayat, Struk POS, & Produk.';
    } else if (resetStock) {
        summary.textContent = 'Hapus permanen seluruh Riwayat & Struk POS, lalu stok jadi 0.';
    } else {
        summary.textContent = 'Hapus permanen seluruh Riwayat & Struk POS.';
    }

    new bootstrap.Modal(document.getElementById('resetDataModal')).show();
}
</script>
@endpush
