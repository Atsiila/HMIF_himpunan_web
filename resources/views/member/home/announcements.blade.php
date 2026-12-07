@extends('layouts.member')

@section('title', 'Pengumuman')
@section('page_title', 'Pengumuman untuk Saya')

@section('content')
    <x-admin.header title="Pengumuman" subtitle="Hanya pengumuman yang memang ditujukan untuk Anda sebagai anggota / pengurus." />

    @php
        $batchLabel = $context['batch'] ?: '—';
        $scopeParts = [$context['is_pengurus'] ? 'pengurus' : 'anggota'];
        $scopeParts[] = count($context['department_ids']) . ' dept';
        $scopeParts[] = count($context['division_ids']) . ' divisi';
        $scopeLabel = implode(', ', $scopeParts);
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Muncul" :value="$announcements->total()" icon="bi-megaphone" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Belum Dibaca (halaman ini)" :value="$unreadOnPage" icon="bi-envelope-open" tone="warning" /></div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Angkatan Anda" icon="bi-person-check" tone="success"
                :value="$batchLabel" hint="Pengumuman berbasis angkatan" />
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Cakupan Lain" icon="bi-diagram-3" tone="primary"
                :value="$scopeLabel" hint="Berdasarkan jabatan aktif periode ini" />
        </div>
    </div>

    @forelse ($announcements as $announcement)
        <x-admin.card id="announcement-{{ $announcement->getKey() }}"
            title="{{ $announcement->title }}"
            :actions="$announcement->published_at->format('d F Y H:i')">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <x-status-badge :status="$announcement->priority" />
                <span class="badge badge-soft-info">{{ Str::ucfirst(str_replace('_', ' ', $announcement->audience)) }}</span>
                @if ($announcement->reader)
                    <span class="small text-secondary">Diterbitkan oleh {{ $announcement->reader->name }}</span>
                @endif
                @if ($announcement->reads->isNotEmpty())
                    <span class="badge badge-soft-success"><i class="bi bi-check2 me-1"></i>Sudah dibaca</span>
                @else
                    <span class="badge badge-soft-warning"><i class="bi bi-dot me-1"></i>Belum dibaca</span>
                @endif
            </div>

            {{-- Konten sudah dibersihkan saat disimpan; disaring lagi di sini sebagai lapis kedua. --}}
            <div>{!! \App\Support\Html::sanitize($announcement->content) !!}</div>

            @if ($announcement->attachment)
                <a href="{{ asset('storage/'.$announcement->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-3">
                    <i class="bi bi-paperclip me-1"></i>Unduh lampiran
                </a>
            @endif

            @if ($announcement->expires_at)
                <div class="small text-secondary mt-2">Berlaku sampai {{ $announcement->expires_at->format('d/m/Y H:i') }}</div>
            @endif

            @if ($announcement->reads->isEmpty())
                <form method="POST" action="{{ route('member.announcements.read', $announcement) }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-check2-circle me-1"></i>Tandai sudah dibaca
                    </button>
                </form>
            @endif
        </x-admin.card>
    @empty
        <x-admin.card>
            <x-admin.empty icon="bi-megaphone" title="Belum ada pengumuman"
                text="Pengumuman untuk seluruh anggota, pengurus, departemen, divisi, atau angkatan Anda akan tampil di sini." />
        </x-admin.card>
    @endforelse

    {{ $announcements->links() }}
@endsection
