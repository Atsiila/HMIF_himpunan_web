@extends('layouts.public')

@section('title', 'Program Kerja — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Rencana Kerja" title="Program Kerja"
        text="Seluruh program pada periode aktif, lengkap dengan penanggung jawab dan progres pelaksanaannya."
        :crumbs="['Beranda' => route('public.home'), 'Program Kerja' => '#']" />

    <section class="section">
        <div class="container">
            <form method="GET" class="hmif-card p-3 p-lg-4 mb-5 gs_reveal" role="search">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold" for="q">Cari program</label>
                        <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="nama atau deskripsi">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold" for="department">Divisi</label>
                        <select name="department" id="department" class="form-select" data-auto-submit>
                            <option value="">Semua divisi</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold" for="status">Status</label>
                        <select name="status" id="status" class="form-select" data-auto-submit>
                            <option value="">Semua</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary rounded-pill">Cari</button>
                    </div>
                </div>
            </form>

            <div class="row g-4">
                @forelse ($programs as $program)
                    <div class="col-md-6 col-lg-4"><x-public.program-card :program="$program" /></div>
                @empty
                    <div class="col-12"><div class="hmif-card p-5 text-center text-secondary">Tidak ada program kerja yang cocok dengan filter.</div></div>
                @endforelse
            </div>

            <div class="mt-5">{{ $programs->links() }}</div>
        </div>
    </section>
@endsection
