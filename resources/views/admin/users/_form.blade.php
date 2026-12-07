@php
    $isEdit = $user->exists;
    $action = $isEdit ? route('admin.users.update', $user) : route('admin.users.store');
    $selectedRoles = $selectedRoles ?? [];
@endphp

<form method="POST" action="{{ $action }}" data-validate novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Identitas Akun">
                <div class="row g-3">
                    <x-form.input name="name" label="Nama lengkap" col="col-12" required
                                  :value="$user->name" placeholder="Nama yang tampil di header panel admin"/>

                    <x-form.input name="email" label="Email login" col="col-12 col-md-7" type="email" required
                                  :value="$user->email" placeholder="nama@hmif.local"
                                  hint="Email harus unik dan dipakai sebagai username saat masuk."/>

                    <x-form.input name="phone" label="Nomor telepon" col="col-12 col-md-5"
                                  :value="$user->phone" placeholder="08xxxxxxxxxx"/>

                    @if ($isEdit)
                        <x-form.input name="password" label="Password baru" col="col-12 col-md-6" type="password"
                                      autocomplete="new-password"
                                      hint="Kosongkan bila tidak ingin mengganti password."/>

                        <x-form.input name="password_confirmation" label="Konfirmasi password" col="col-12 col-md-6"
                                      type="password" autocomplete="new-password"/>
                    @else
                        <x-form.input name="password" label="Password" col="col-12 col-md-6" type="password" required
                                      autocomplete="new-password" hint="Minimal 8 karakter."/>

                        <x-form.input name="password_confirmation" label="Konfirmasi password" col="col-12 col-md-6"
                                      type="password" required autocomplete="new-password"/>
                    @endif
                </div>

                @error('password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </x-admin.card>

            <x-admin.card title="Role &amp; Hak Akses">
                <p class="small text-secondary">
                    Centang satu atau lebih role. Hak akses pengguna adalah gabungan permission dari seluruh role yang
                    dipilih; bila tidak ada yang dicentang, role <em>Anggota</em> dipakai sebagai default.
                </p>

                <div class="row g-2">
                    @foreach ($roles as $role)
                        <div class="col-12 col-md-6">
                            <label class="role-pick d-flex align-items-start gap-2 border rounded p-2 h-100">
                                <input class="form-check-input mt-1" type="checkbox" name="roles[]"
                                       value="{{ $role->id }}"
                                       id="role-{{ $role->id }}"
                                       @checked(in_array($role->id, array_map('intval', $selectedRoles), true))>
                                <span class="lh-sm">
                                    <span class="small fw-semibold d-block">{{ $role->name }}</span>
                                    <span class="small text-secondary">
                                        {{ $role->code }} · level {{ $role->level }} ·
                                        {{ $role->permissions_count ?? 0 }} permission
                                        @if ($role->is_system)<span class="badge badge-soft-info ms-1">Sistem</span>@endif
                                    </span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>

                @error('roles')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            <x-admin.card title="Status &amp; Tautan">
                <x-form.select name="member_id" label="Tautkan ke data anggota" col="mb-3"
                               :options="$members" :selected="$user->member?->id"
                               placeholder="— Tidak ditautkan —"
                               hint="Hanya anggota yang belum punya akun yang muncul. Email & telepon anggota diisi bila masih kosong."/>

                <x-form.switch name="is_active" label="Status akun"
                               text="Akun aktif (boleh masuk ke panel admin)"
                               :checked="$isEdit ? (bool) $user->is_active : true"/>

                @if ($isEdit)
                    <hr class="my-3">
                    <dl class="small mb-0">
                        <dt class="text-secondary">Terdaftar</dt>
                        <dd>{{ $user->created_at?->translatedFormat('d F Y') ?? '—' }}</dd>

                        <dt class="text-secondary">Login terakhir</dt>
                        <dd>{{ $user->last_login_at ? $user->last_login_at->translatedFormat('d F Y H:i') : 'Belum pernah masuk' }}</dd>

                        <dt class="text-secondary">Verifikasi email</dt>
                        <dd>{{ $user->email_verified_at ? $user->email_verified_at->translatedFormat('d F Y') : 'Belum diverifikasi' }}</dd>
                    </dl>
                @endif
            </x-admin.card>

            <x-admin.card title="Pratinjau">
                <div class="d-flex align-items-center gap-3">
                    <img src="{{ $user->avatar_url }}" alt="Avatar" width="48" height="48"
                         class="rounded-circle border">
                    <div class="lh-sm">
                        <div class="fw-semibold">{{ $user->name ?: 'Nama pengguna' }}</div>
                        <div class="small text-secondary">{{ $user->email ?: 'email@hmif.local' }}</div>
                    </div>
                </div>
            </x-admin.card>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-save"></i> {{ $isEdit ? 'Simpan perubahan' : 'Buat akun' }}
                </button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm">Batal</a>
            </div>
        </div>
    </div>
</form>

@if ($isEdit && $user->id !== auth()->id())
    <div class="row g-3 mt-1">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Zona Berbahaya">
                <p class="small text-secondary mb-3">
                    Menghapus akun permanen hanya berlaku bila akun tidak tertaut data anggota dan tidak memegang role
                    sistem. Selain itu akun akan dinonaktifkan.
                </p>
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-delete-url="{{ route('admin.users.destroy', $user) }}"
                        data-delete-name="akun {{ $user->email }}">
                    <i class="bi bi-trash"></i> Hapus akun
                </button>
            </x-admin.card>
        </div>
    </div>
@endif
