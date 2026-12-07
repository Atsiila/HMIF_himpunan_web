@extends('layouts.admin')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
    <x-admin.header title="Profil Saya" :subtitle="'Masuk sebagai ' . $user->email . ' · ' . $user->role_label" />

    <div class="row g-4">
        <div class="col-lg-4">
            <x-admin.card title="Akun">
                <div class="text-center mb-3">
                    <img src="{{ $user->avatar_url }}" alt="" width="96" height="96" class="rounded-circle" style="object-fit:cover">
                    <div class="fw-bold mt-2">{{ $user->name }}</div>
                    <div class="small text-muted">{{ $user->role_label }}</div>
                </div>
                <ul class="list-unstyled small mb-0">
                    <li class="d-flex justify-content-between py-1"><span class="text-muted">Email</span><span>{{ $user->email }}</span></li>
                    <li class="d-flex justify-content-between py-1"><span class="text-muted">Telepon</span><span>{{ $user->phone ?: '—' }}</span></li>
                    <li class="d-flex justify-content-between py-1"><span class="text-muted">Terakhir masuk</span><span>{{ $user->last_login_at?->translatedFormat('d F Y H:i') ?: '—' }}</span></li>
                    <li class="d-flex justify-content-between py-1"><span class="text-muted">Status akun</span>
                        <span>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </li>
                    @if ($user->member)
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">NIM</span><span>{{ $user->member->nim ?: '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">Anggota</span><span>{{ $user->member->status }}</span></li>
                    @endif
                </ul>
            </x-admin.card>
        </div>

        <div class="col-lg-8">
            <x-admin.card title="Data Pribadi">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    @method('PATCH')
                    <div class="col-md-6">
                        <x-form.input name="name" label="Nama Lengkap" :value="$user->name" required col="mb-0" />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="email" label="Email" type="email" :value="$user->email" required col="mb-0" />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="phone" label="Nomor WhatsApp" type="text" :value="$user->phone" placeholder="0812…" col="mb-0" />
                    </div>
                    <div class="col-md-6">
                        <x-form.file name="avatar" label="Foto Profil" accept="image/*" :preview="$user->avatar ? asset('storage/' . $user->avatar) : null"
                                     hint="JPG/PNG, maksimal 2 MB, disarankan kotak 1:1" col="mb-0" />
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info small py-2 mb-3">
                            <i class="bi bi-info-circle me-1"></i> Perubahan email dan telepon juga memperbarui data anggota yang tertaut pada akun ini.
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    </div>
                </form>
            </x-admin.card>

            <x-admin.card title="Ganti Password">
                <form method="POST" action="{{ route('profile.password') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4">
                        <x-form.input name="current_password" label="Password Saat Ini" type="password" required col="mb-0" />
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="password" label="Password Baru" type="password" required col="mb-0" hint="Minimal 8 karakter" />
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="password_confirmation" label="Ulangi Password Baru" type="password" required col="mb-0" />
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-primary"><i class="bi bi-key me-1"></i>Ganti Password</button>
                    </div>
                </form>
            </x-admin.card>

            <x-admin.card title="Hak Akses">
                @forelse ($user->roles as $role)
                    <span class="badge badge-soft-primary me-1 mb-1">{{ $role->name }}</span>
                @empty
                    <p class="small text-muted mb-0">Akun ini belum memiliki role. Hubungi Super Admin untuk penetapan role.</p>
                @endforelse
                <div class="small text-muted mt-2">
                    Jumlah permission aktif: {{ $user->permissionSlugs()->count() }}
                    @if ($user->isSuperAdmin()) · Super Admin memiliki seluruh hak akses @endif
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
