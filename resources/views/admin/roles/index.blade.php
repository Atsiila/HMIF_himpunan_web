@extends('layouts.admin')

@section('title', 'Role & Hak Akses')
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Role &amp; Hak Akses"
        subtitle="Role mengelompokkan permission. Definisi permission itu sendiri ditetapkan aplikasi (App\Support\Permissions) dan tidak dapat ditambah dari layar ini.">
        @slot('actions')
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-people"></i> Akun Pengguna
            </a>
            <a href="{{ route('admin.roles.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Role
            </a>
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Total role" :value="$roles->count()" icon="bi-shields" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Permission tersedia" :value="$totalPermission" icon="bi-key-fill" tone="info"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Akun berpemegang role" :value="$totalPengguna" icon="bi-person-gear" tone="success"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Akun tanpa role" :value="$tanpaRole" icon="bi-exclamation-triangle"
                :tone="$tanpaRole > 0 ? 'warning' : 'success'"
                hint="{{ $tanpaRole > 0 ? 'Perlu ditetapkan role-nya' : 'Semua akun punya role' }}"/>
        </div>
    </div>

    <x-admin.card title="Daftar Role" :actions="$roles->count() . ' role tersimpan'" bodyClass="p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr class="small text-uppercase text-secondary">
                    <th>Role</th>
                    <th class="d-none d-md-table-cell">Level</th>
                    <th>Permission</th>
                    <th>Anggota role</th>
                    <th class="d-none d-lg-table-cell">Keterangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td>
                            <div class="fw-semibold">
                                {{ $role->name }}
                                @if ($role->is_system)
                                    <span class="badge badge-soft-info ms-1">Sistem</span>
                                @endif
                            </div>
                            <code class="small text-secondary">{{ $role->code }}</code>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <span class="small">{{ $role->level }}</span>
                            <div class="small text-secondary">{{ $role->level <= 10 ? 'pengurus inti' : 'umum' }}</div>
                        </td>
                        <td>
                            <span class="badge badge-soft-primary">{{ $role->permissions_count }}</span>
                            @if ($role->code === 'super-admin')
                                <div class="small text-secondary">Menembus semua permission</div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.users.index', ['role' => $role->code]) }}"
                               class="text-decoration-none small">
                                <i class="bi bi-people"></i> {{ $role->users_count }} akun
                            </a>
                        </td>
                        <td class="d-none d-lg-table-cell small text-secondary">
                            {{ Str::limit($role->description ?? '—', 60) }}
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-light"
                               title="Kelola hak akses">
                                <i class="bi bi-pencil"></i> Kelola
                            </a>
                            @unless ($role->is_system)
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus role"
                                        data-delete-url="{{ route('admin.roles.destroy', $role) }}"
                                        data-delete-name="role {{ $role->name }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card title="Cara Kerja Hak Akses">
        <ol class="small text-secondary mb-0 ps-3">
            <li>Login pengguna memeriksa status akun aktif, lalu menyatukan permission dari seluruh role yang dimiliki.</li>
            <li>Role <code>super-admin</code> selalu punya hak penuh tanpa membaca tabel permission.</li>
            <li>Perubahan permission pada sebuah role langsung mengosongkan cache hak akses seluruh akun di role itu.</li>
            <li>Role sistem (super-admin, pengurus, anggota) tidak dapat dihapus dari layar ini.</li>
        </ol>
    </x-admin.card>
@endsection
