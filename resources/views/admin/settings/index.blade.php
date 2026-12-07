@extends('layouts.admin')

@section('title', 'Pengaturan Website')
@section('page_title', 'Pengaturan')

@section('content')
    <x-admin.header
        title="Pengaturan Website"
        subtitle="Nilai berikut dipakai tampilan publik, kop laporan PDF, dan notifikasi. Perubahan langsung berlaku karena cache pengaturan ikut dikosongkan."/>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Identitas pada kop laporan &amp; dokumen">
                <div class="row g-3">
                    @foreach ($grouped->get('general', collect())->whereNotIn('type', ['image']) as $row)
                        <div class="col-12 {{ $row->type === 'textarea' ? '' : 'col-lg-6' }}">
                            @include('admin.settings._field', ['row' => $row])
                        </div>
                    @endforeach
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Logo &amp; Favicon">
                <p class="small text-secondary">
                    Berkas gambar disimpan pada disk publik dan mengganti berkas sebelumnya. Format PNG/SVG/WEBP/JPG,
                    maksimal 1 MB.
                </p>

                @foreach ($imageSettings as $key => $row)
                    <form method="POST" action="{{ route('admin.settings.logo') }}" enctype="multipart/form-data"
                          class="border rounded p-3 mb-3">
                        @csrf
                        <input type="hidden" name="key" value="{{ $key }}">

                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="small fw-semibold">{{ $row->label ?? $key }}</span>
                            <span class="badge {{ $row->value ? 'badge-soft-success' : 'text-bg-light' }}">
                                {{ $row->value ? 'Terpasang' : 'Belum ada' }}
                            </span>
                        </div>

                        <div class="bg-light rounded border d-flex align-items-center justify-content-center mb-2"
                             style="height: 76px;">
                            @if ($row->value)
                                <img src="{{ \App\Models\Setting::url($key) }}" alt="{{ $row->label }}"
                                     style="max-height: 60px; max-width: 100%; object-fit: contain;">
                            @else
                                <span class="small text-secondary">Belum ada gambar</span>
                            @endif
                        </div>

                        <input type="file" class="form-control form-control-sm mb-2" name="file"
                               id="upload-{{ $key }}" accept=".png,.jpg,.jpeg,.webp,.svg" required>
                        @error('file')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror

                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="bi bi-upload"></i> Unggah {{ Str::lower($row->label ?? $key) }}
                        </button>
                    </form>
                @endforeach

                @if ($imageSettings->isEmpty())
                    <p class="small text-secondary mb-0">Baris pengaturan bertipe <code>image</code> belum tersedia
                        di tabel <code>settings</code>.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Periode Kepengurusan Aktif">
                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-2 small text-secondary">
                        Saat ini aktif:
                        <strong>{{ $activePeriod?->name ?? 'belum ada periode aktif' }}</strong>
                    </div>

                    <select class="form-select form-select-sm" name="active_management_period_id"
                            id="active_management_period_id">
                        <option value="">{{ $activePeriod ? 'Tetap: ' . $activePeriod->name : '— Belum ditetapkan —' }}</option>
                        @foreach ($periodOptions as $id => $name)
                            <option value="{{ $id }}" @selected($activePeriod && $activePeriod->id === $id)>
                                {{ $name }}{{ $activePeriod && $activePeriod->id === $id ? ' (aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('active_management_period_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    <div class="form-text small mt-2">
                        Mengganti periode hanya memindahkan status <em>aktif</em>; data periode lama tidak dihapus.
                    </div>

                    <button type="submit" class="btn btn-sm btn-outline-primary mt-3">
                        <i class="bi bi-arrow-repeat"></i> Terapkan periode
                    </button>
                </form>
            </x-admin.card>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" id="settings-form">
        @csrf
        @method('PUT')

        @foreach ($groupLabels as $group => $label)
            @php
                $rows = collect($grouped->get($group, collect()))
                    ->reject(fn ($row) => $row->type === 'image')
                    ->values();
            @endphp

            @if ($rows->isEmpty())
                @continue
            @endif

            <x-admin.card :title="$label" class="mb-4">
                <div class="row g-3">
                    @foreach ($rows as $row)
                        <div class="{{ $row->type === 'textarea' ? 'col-12 col-lg-6' : 'col-12 col-md-6 col-xl-4' }}">
                            @include('admin.settings._field', ['row' => $row])
                        </div>
                    @endforeach
                </div>
            </x-admin.card>
        @endforeach

        <div class="d-flex flex-wrap gap-2 align-items-center">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-save"></i> Simpan semua pengaturan
            </button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light btn-sm">Reset changes</a>
            <span class="small text-secondary">
                Hanya nilai yang benar-benar berubah yang dituliskan ulang ke basis data.
            </span>
        </div>
    </form>

    <x-admin.card title="Catatan Teknis" class="mb-4">
        <ul class="small text-secondary mb-0 ps-3">
            <li><code>theme_primary</code>, <code>theme_accent</code>, dan <code>theme_nav</code> dibaca layout publik
                untuk warna CSS; nilai admin panel tidak berubah dari sini.</li>
            <li>Setting dengan <code>is_public = 0</code> hanya bisa dibaca dari kode internal (helper
                <code>setting()</code>), tidak disertakan ke halaman publik.</li>
            <li>Logo &amp; favicon disimpan sebagai path pada disk <code>public</code>; berkas lama dihapus saat
                unggah baru.</li>
        </ul>
    </x-admin.card>
@endsection
