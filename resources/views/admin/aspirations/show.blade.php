@extends('layouts.admin')

@section('title', 'Aspirasi ' . $aspiration->title)
@section('page_title', 'Aspirasi')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss).
        $badgeStatus = ['closed' => ['completed', 'Ditutup']];
    @endphp
    <x-admin.header :title="$aspiration->title" :subtitle="ucfirst($aspiration->category) . ' masuk ' . $aspiration->created_at->translatedFormat('d F Y H:i')" back="{{ route('admin.aspirations.index') }}">
        @slot('actions')
            @permission('aspirations.respond')
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.aspirations.destroy', $aspiration) }}" data-delete-name="aspirasi ini">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Isi Aspirasi" bodyClass="p-3 p-lg-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$badgeStatus[$aspiration->status][0] ?? $aspiration->status" :label="$badgeStatus[$aspiration->status][1] ?? null" />
                    <span class="badge badge-soft-info">{{ ucfirst($aspiration->category) }}</span>
                    @if ($aspiration->is_anonymous)
                        <span class="badge badge-soft-primary"><i class="bi bi-incognito me-1"></i>Tertulis anonim</span>
                    @endif
                </div>

                <div class="mb-3">{!! nl2br(e($aspiration->content)) !!}</div>

                <dl class="row small mb-0">
                    <dt class="col-sm-3">Pelapor</dt>
                    <dd class="col-sm-9">
                        @if ($aspiration->is_anonymous)
                            <em class="text-muted">Tertulis anonim — identitas pelapor sengaja disembunyikan dari sistem tampilan.</em>
                        @else
                            {{ $aspiration->member?->full_name ?: ($aspiration->name ?: 'Tidak disebutkan') }}
                            @if ($aspiration->email)
                                · <a href="mailto:{{ $aspiration->email }}" class="text-decoration-none">{{ $aspiration->email }}</a>
                            @endif
                        @endif
                    </dd>

                    <dt class="col-sm-3">Departemen tujuan</dt><dd class="col-sm-9">{{ $aspiration->department?->name ?? '—' }}</dd>
                    <dt class="col-sm-3">Diterima pada</dt><dd class="col-sm-9">{{ $aspiration->created_at->translatedFormat('d F Y H:i') }}</dd>
                    <dt class="col-sm-3">Diperbarui</dt><dd class="col-sm-9">{{ $aspiration->updated_at->translatedFormat('d F Y H:i') }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Tanggapan Pengurus" :actions="$aspiration->responses->count() . ' balasan'" bodyClass="p-3 p-lg-4">
                @forelse ($aspiration->responses->sortBy('created_at') as $response)
                    <div class="d-flex gap-2 mb-3">
                        <span class="avatar-circle flex-shrink-0" style="width:32px;height:32px;font-size:.72rem;">{{ $response->user?->initials ?? '?' }}</span>
                        <div class="flex-grow-1">
                            <div class="bg-light rounded p-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="small">{{ $response->user?->name ?? 'Pengurus' }}</strong>
                                    <span class="text-muted" style="font-size:.7rem">{{ $response->created_at->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <div class="small mt-1">{!! nl2br(e($response->body)) !!}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-chat-dots" title="Belum ada tanggapan" text="Tulis tanggapan di kanan untuk mengubah status menjadi ditanggapi." />
                @endforelse

                @permission('aspirations.respond')
                    <form method="POST" action="{{ route('admin.aspirations.respond', $aspiration) }}" class="pt-3 border-top mt-3" data-validate>
                        @csrf
                        <x-form.textarea name="body" label="Tulis Tanggapan" :rows="4" required col="mb-2"
                            placeholder="Sampaikan hasil tindak lanjut kepada pelapor." />
                        <button class="btn btn-sm btn-primary"><i class="bi bi-reply me-1"></i>Kirim Tanggapan</button>
                    </form>
                @endpermission
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Status Penanganan" bodyClass="p-3 p-lg-4">
                @permission('aspirations.respond')
                    <form method="POST" action="{{ route('admin.aspirations.status', $aspiration) }}">
                        @csrf
                        @method('PATCH')
                        <x-form.select name="status" label="Ubah status"
                            :options="['new' => 'Baru', 'in_progress' => 'Sedang ditangani', 'responded' => 'Ditanggapi', 'closed' => 'Ditutup']"
                            :selected="$aspiration->status" placeholder="false" />
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-check2 me-1"></i>Simpan Status</button>
                    </form>
                @else
                    <p class="small text-muted mb-0">Perubahan status dan tanggapan memerlukan hak <em>Menanggapi aspirasi</em>.</p>
                @endpermission
            </x-admin.card>

            <x-admin.card title="Perhatian Privasi" bodyClass="p-3 p-lg-4">
                <p class="small text-muted mb-0">
                    @if ($aspiration->is_anonymous)
                        Pengajuan ini ditulis tanpa membuka identitas. Sistem menampilkan keterangan
                        <strong>“Tertulis anonim”</strong> dan tidak pernah menayangkan nama, email, maupun tautan akun pada halaman apa pun.
                    @else
                        Pelapor membuka identitasnya, sehingga pengurus dapat menindaklanjuti melalui kontak yang diberikan.
                    @endif
                </p>
            </x-admin.card>
        </div>
    </div>
@endsection
