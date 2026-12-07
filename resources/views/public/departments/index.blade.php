@extends('layouts.public')

@section('title', 'Divisi — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Organisasi" title="Divisi"
        :text="$period ? 'Unit kerja pada ' . $period->name : 'Unit kerja organisasi.'"
        :crumbs="['Beranda' => route('public.home'), 'Divisi' => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-4 gs_stagger" data-stagger="0.08">
                @forelse ($departments as $department)
                    <div class="col-md-6 col-lg-4">
                        <x-public.department-card :department="$department" />
                    </div>
                @empty
                    <div class="col-12">
                        <div class="hmif-card p-5 text-center text-secondary">Belum ada divisi yang dipublikasikan pada periode aktif.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
