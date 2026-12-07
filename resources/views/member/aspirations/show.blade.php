@extends('layouts.member')

@section('title', 'Detail Aspirasi')
@section('page_title', 'Detail Aspirasi')

@section('content')
    <x-admin.header title="{{ $aspiration->title }}"
        :subtitle="'Terkirim ' . $aspiration->created_at->format('d F Y H:i')"
        :back="route('member.aspirations')" />

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <x-admin.card title="Isi Aspirasi">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge badge-soft-info">{{ Str::ucfirst($categories[$aspiration->category] ?? $aspiration->category) }}</span>
                    <x-status-badge :status="$aspiration->status" />
                    @if ($aspiration->department)
                        <span class="badge badge-soft-primary">{{ $aspiration->department->name }}</span>
                    @endif
                    @if ($aspiration->is_anonymous)
                        <span class="badge badge-soft-secondary"><i class="bi bi-incognito me-1"></i>Tanpa nama</span>
                    @endif
                </div>

                <p class="mb-0" style="white-space: pre-line;">{{ $aspiration->content }}</p>
            </x-admin.card>

            <x-admin.card title="Tanggapan Pengurus" :actions="$aspiration->responses->count() . ' tanggapan'">
                @forelse ($aspiration->responses as $response)
                    <div class="border-start border-3 ps-3 mb-3 {{ $loop->last ? 'mb-0' : '' }}">
                        <div class="small fw-semibold">
                            {{ $response->user->name ?? 'Pengurus' }}
                            <span class="text-secondary fw-normal">— {{ $response->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="small mb-0 mt-1" style="white-space: pre-line;">{{ $response->body }}</p>
                    </div>
                @empty
                    <x-admin.empty icon="bi-chat-dots" title="Belum ada tanggapan"
                        text="Aspirasi Anda masih menunggu diproses. Check kembali halaman ini setelah pengurus menulis tanggapan." />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-5">
            <x-admin.card title="Ringkasan">
                <dl class="row small mb-0">
                    <dt class="col-6 text-secondary">Nomor</dt>
                    <dd class="col-6 mb-2">#{{ $aspiration->getKey() }}</dd>

                    <dt class="col-6 text-secondary">Kategori</dt>
                    <dd class="col-6 mb-2">{{ $categories[$aspiration->category] ?? $aspiration->category }}</dd>

                    <dt class="col-6 text-secondary">Status</dt>
                    <dd class="col-6 mb-2"><x-status-badge :status="$aspiration->status" /></dd>

                    <dt class="col-6 text-secondary">Pengirim tercatat</dt>
                    <dd class="col-6 mb-2">{{ $aspiration->display_name }}</dd>

                    <dt class="col-6 text-secondary">Dikirim</dt>
                    <dd class="col-6 mb-2">{{ $aspiration->created_at->format('d/m/Y H:i') }}</dd>

                    <dt class="col-6 text-secondary">Terakhir diubah</dt>
                    <dd class="col-6 mb-0">{{ $aspiration->updated_at->format('d/m/Y H:i') }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Privasi Anda">
                <p class="small mb-0">
                    <i class="bi bi-shield-check me-1"></i>
                    Halaman ini hanya bisa dibuka oleh akun Anda. Nama dan email tidak disimpan untuk aspirasi tanpa nama,
                    sehingga pengurus yang menanggapi hanya melihat isi pesan beserta departemen yang Anda tuju.
                </p>
                <a href="{{ route('member.aspirations') }}" class="btn btn-sm btn-outline-secondary mt-3">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke daftar aspirasi
                </a>
            </x-admin.card>
        </div>
    </div>
@endsection
