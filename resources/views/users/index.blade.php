@extends('layouts.app')

@section('title', 'Kelola Akun - Stockify POS')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Kelola Akun Pengguna</h2>
        <p class="text-secondary mb-0">Tambah kasir baru, atur hak akses (RBAC), atau reset password akun.</p>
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

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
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
                                        onclick="openEditUser('{{ route('users.update', $u) }}', '{{ addslashes($u->name) }}', '{{ $u->role }}')"
                                        title="Edit / Reset Password">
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
                    <input type="email" name="email" class="form-control" required placeholder="contoh: kasir2@stockify.app">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" required>
                        <option value="kasir">Kasir (POS & Mutasi Stok)</option>
                        <option value="admin">Admin (Akses Penuh)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit & Reset Password -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editUserForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Akun / Reset Password</h5>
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
                <div class="mb-2">
                    <label class="form-label fw-semibold small">Password Baru <small class="text-secondary">(Kosongkan jika tidak diubah)</small></label>
                    <input type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openEditUser(url, name, role) {
    document.getElementById('editUserForm').action = url;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserRole').value = role;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}
</script>
@endpush