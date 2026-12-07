@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Akun Pengguna"
        subtitle="Akun login panel admin. Hak akses ditentukan dari role, bukan dari akun secara langsung.">
        @slot('actions')
            <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-shield-lock"></i> Role &amp; Hak Akses
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-person-plus-fill"></i> Tambah Akun
            </a>
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Total akun" :value="$totalUser" icon="bi-people-fill" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Akun aktif" :value="$totalAktif" icon="bi-person-check-fill" tone="success"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Nonaktif" :value="$totalNonAktif" icon="bi-person-x-fill" tone="danger"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Tanpa tautan anggota" :value="$tanpaAnggota" icon="bi-link-45deg" tone="warning"/>
        </div>
    </div>

    <x-admin.card title="Filter &amp; Pencarian">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <x-form.input name="q" label="Cari nama / email / telepon" col="col-12 col-md-4"
                placeholder="Contoh: Budi atau budi@hmif.local" :value="$filters['q'] ?? null"/>

            <x-form.select name="role" label="Role" col="col-6 col-md-3" placeholder="Semua role"
                :options="$roles->pluck('name', 'code')->all()" :selected="$filters['role'] ?? null"/>

            <x-form.select name="status" label="Status akun" col="col-6 col-md-2" placeholder="Semua"
                :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" :selected="$filters['status'] ?? null"/>

            <x-form.select name="tautan" label="Tautan anggota" col="col-6 col-md-2" placeholder="Semua"
                :options="['ada' => 'Sudah tertaut', 'tanpa' => 'Belum tertaut']" :selected="$filters['tautan'] ?? null"/>

            <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Terapkan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light">Reset</a>
                <span class="small text-secondary align-self-center">
                    Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} akun
                </span>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Daftar Akun" :actions="$users->total() . ' akun'" bodyClass="p-0">
        @if ($users->isEmpty())
            <x-admin.empty icon="bi-person-slash" title="Belum ada akun"
                text="Sesuaikan filter atau tambahkan akun pengguna baru.">
                <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary">Tambah Akun</a>
            </x-admin.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr class="small text-uppercase text-secondary">
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th class="d-none d-lg-table-cell">Tautan anggota</th>
                        <th class="d-none d-md-table-cell">Aktivitas</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $user->avatar_url }}" alt="Avatar {{ $user->name }}"
                                         width="36" height="36" class="rounded-circle border" loading="lazy">
                                    <div class="lh-sm">
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="fw-semibold text-decoration-none">{{ $user->name }}</a>
                                        <div class="small text-secondary">{{ $user->email }}</div>
                                        @if ($user->isSuperAdmin())
                                            <span class="badge badge-soft-info mt-1">Pemegang hak penuh</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @forelse ($user->roles as $role)
                                    <span class="badge badge-soft-primary mb-1">{{ $role->name }}</span>
                                @empty
                                    <span class="small text-danger">Tanpa role</span>
                                @endforelse
                            </td>
                            <td class="d-none d-lg-table-cell">
                                @if ($user->member)
                                    <div class="small fw-semibold">{{ $user->member->full_name }}</div>
                                    <div class="small text-secondary">{{ $user->member->nim }}</div>
                                @else
                                    <span class="small text-secondary">Belum tertaut</span>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="small">{{ $user->activity_logs_count }} log</div>
                                <div class="small text-secondary">
                                    {{ $user->last_login_at ? 'Masuk ' . $user->last_login_at->diffForHumans() : 'Belum pernah masuk' }}
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <x-status-badge :status="$user->is_active ? 'aktif' : 'non_aktif'"/>
                                @if (! $user->email_verified_at)
                                    <div class="small text-secondary mt-1">Email belum diverifikasi</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-light" title="Ubah">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                                      class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-light"
                                            title="{{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                        <i class="bi {{ $user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                    </button>
                                </form>

                                @if ($user->id !== auth()->id())
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus akun"
                                            data-delete-url="{{ route('admin.users.destroy', $user) }}"
                                            data-delete-name="akun {{ $user->email }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-card-body">
                {{ $users->links() }}
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Catatan Keamanan">
        <ul class="small text-secondary mb-0 ps-3">
            <li>Akun yang sedang dipakai tidak dapat dinonaktifkan atau dihapus dari layar ini.</li>
            <li>Satu-satunya akun Super Admin aktif tidak bisa dinonaktifkan agar sistem tidak terkunci.</li>
            <li>Akun tertaut data anggota atau memegang role sistem hanya dinonaktifkan, tidak dihapus permanen.</li>
        </ul>
    </x-admin.card>
@endsection
