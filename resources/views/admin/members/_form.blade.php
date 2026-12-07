@php
    $isEdit = $member->exists;
    $action = $isEdit ? route('admin.members.update', $member) : route('admin.members.store');
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" data-validate novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Identitas Anggota">
                <div class="row g-3">
                    <x-form.input name="nim" label="NIM" col="col-12 col-md-6" required
                                  :value="$member->nim" placeholder="Contoh: 2023TI001"/>

                    <x-form.input name="batch" label="Angkatan" col="col-6 col-md-3" type="number" required
                                  :value="$member->batch ?? date('Y')" inputmode="numeric"/>

                    <x-form.select name="status" label="Status keanggotaan" col="col-6 col-md-3"
                                   :options="$statuses" :selected="$member->status ?? 'aktif'" required :placeholder="false"/>

                    <x-form.input name="full_name" label="Nama lengkap" col="col-12" required
                                  :value="$member->full_name" placeholder="Nama sesuai kartu tanda anggota"/>

                    <x-form.input name="study_program" label="Program studi" col="col-12 col-md-6" required
                                  :value="$member->study_program ?? 'Teknik Informatika'"/>

                    <x-form.select name="gender" label="Jenis kelamin" col="col-6 col-md-3"
                                   :options="$genders" :selected="$member->gender" placeholder="— Belum diisi —"/>

                    <x-form.input name="joined_at" label="Tanggal bergabung" col="col-6 col-md-3" type="date"
                                  :value="$member->joined_at?->format('Y-m-d')"/>

                    <x-form.input name="email" label="Email" col="col-12 col-md-6" type="email"
                                  :value="$member->email" placeholder="nama@contoh-mahasiswa.ac.id"
                                  hint="Dapat digunakan untuk akun login. Opsional."/>

                    <x-form.input name="phone" label="Nomor telepon" col="col-12 col-md-6"
                                  :value="$member->phone" placeholder="08xxxxxxxxxx"/>

                    <x-form.textarea name="address" label="Alamat" col="col-12" rows="3"
                                     :value="$member->address" hint="Alamat domisili untuk keperluan surat-menyurat organisasi."/>

                    <x-form.textarea name="notes" label="Catatan" col="col-12" rows="3"
                                     :value="$member->notes" hint="Catatan internal, tidak ditampilkan di website publik."/>
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Berkas & Tautan">
                @if ($member->photo)
                    <img src="{{ asset('storage/' . $member->photo) }}" alt="Foto anggota"
                         class="rounded mb-3 w-100" style="max-height: 220px; object-fit: cover;">
                @else
                    <img src="{{ asset('images/member-placeholder.svg') }}" alt="Contoh placeholder foto anggota"
                         class="rounded mb-3 w-100" style="max-height: 220px; object-fit: cover;">
                @endif

                <x-form.file name="photo" label="Foto anggota" accept=".jpg,.jpeg,.png,.webp,.gif"
                             :preview="$member->photo ? asset('storage/' . $member->photo) : null"
                             hint="JPG/PNG/WebP maksimal 2 MB."/>

                <x-form.select name="user_id" label="Tautkan ke akun login" :options="$userOptions"
                               :selected="$member->user_id"
                               placeholder="— Tidak ditautkan —"
                               hint="Hanya akun yang belum memiliki kartu anggota yang muncul di daftar ini."/>
            </x-admin.card>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-save"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan anggota' }}
                </button>
                <a href="{{ $isEdit ? route('admin.members.show', $member) : route('admin.members.index') }}"
                   class="btn btn-light btn-sm">Batal</a>
            </div>
        </div>
    </div>
</form>
