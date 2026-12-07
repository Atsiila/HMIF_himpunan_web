@extends('layouts.public')

@section('title', 'Kegiatan — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Agenda Organisasi" title="Kegiatan HMIF"
        text="Kegiatan yang akan datang, sedang berjalan, dan sudah terlaksana. Pilih tab untuk melihat daftar lengkapnya."
        :crumbs="['Beranda' => route('public.home'), 'Kegiatan' => '#']" />

    <section class="section">
        <div class="container">
            <ul class="nav nav-pills justify-content-center mb-5 gs_reveal" role="tablist">
                @foreach (['mendatang' => 'Mendatang & Berlangsung', 'selesai' => 'Sudah Terlaksana'] as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-4 {{ $tab === $key ? 'active' : 'text-dark' }}"
                           href="{{ route('public.events', ['tab' => $key]) }}" data-no-transition>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>

            <div class="row g-4">
                @forelse ($events as $event)
                    <div class="col-md-6 col-lg-4"><x-public.event-card :event="$event" /></div>
                @empty
                    <div class="col-12">
                        <div class="hmif-card p-5 text-center text-secondary">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                            Belum ada kegiatan pada kategori ini.
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-5">{{ $events->links() }}</div>
        </div>
    </section>
@endsection
