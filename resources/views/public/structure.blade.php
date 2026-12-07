@extends('layouts.public')

@section('title', 'Struktur Organisasi — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Kepengurusan" title="Struktur Organisasi"
        :text="$period ? 'Formasi ' . $period->name . ' (' . $period->year_start . '–' . $period->year_end . '). Susunan ini dibaca langsung dari data kepengurusan aktif.' : 'Belum ada periode kepengurusan aktif yang dipublikasikan.'"
        :crumbs="['Beranda' => route('public.home'), 'Struktur' => '#']" />

    @if ($chart)
        <section class="section">
            <div class="container">
                <div class="org-chart">
                    <div class="text-center">
                        <div class="d-inline-flex flex-column align-items-center">
                            <div class="org-node org-top text-center px-4 py-3">
                                <div class="org-role">Himpunan Mahasiswa</div>
                                <div class="org-name display-font">{{ $site['site_short_name'] ?? 'HMIF' }}</div>
                                <div class="small text-secondary">{{ $period->name }}</div>
                            </div>
                            <div class="org-connector"></div>
                        </div>
                    </div>

                    {{-- Formasi inti --}}
                    <div class="org-row">
                        @foreach ($chart['core'] as $node)
                            <x-public.org-node :node="$node" />
                        @endforeach
                    </div>

                    {{-- Divisi (sejajar mendatar di desktop, responsif di mobile) --}}
                    @if ($chart['departments']->isNotEmpty())
                        <div class="org-connector d-none d-lg-block"></div>
                        <div class="org-branches" style="--branch-count: {{ $chart['departments']->count() }}">
                            @foreach ($chart['departments'] as $group)
                                <div class="org-branch gs_reveal">
                                    <div class="org-branch-label">
                                        <i class="bi bi-diagram-3"></i>
                                        <span>{{ $group['department']->code }}</span>
                                    </div>
                                    <div class="small text-secondary text-center mb-2 px-1 d-flex align-items-center justify-content-center" style="line-height:1.3;min-height:2.6rem">
                                        {{ $group['department']->name }}
                                    </div>

                                    @if ($group['head'])
                                        <x-public.org-node :node="$group['head']" top class="w-100" />
                                    @endif

                                    @php
                                        $filledDirect = $group['direct']->filter(fn ($s) => $s['holder'] !== null);
                                    @endphp
                                    @if ($filledDirect->isNotEmpty() || $group['divisions']->isNotEmpty())
                                        <div class="org-branch-staff">
                                            @foreach ($filledDirect as $staff)
                                                <x-public.org-node :node="$staff" :show-photo="false" class="w-100" />
                                            @endforeach

                                            @foreach ($group['divisions'] as $division)
                                                <div class="hmif-card p-2 text-center w-100">
                                                    <div class="small fw-bold display-font">{{ $division['division']->name }}</div>
                                                </div>
                                                @if ($division['head'])
                                                    <x-public.org-node :node="$division['head']" :show-photo="false" class="w-100" />
                                                @endif
                                                @foreach ($division['staff'] as $staff)
                                                    @if ($staff['holder'])
                                                        <x-public.org-node :node="$staff" :show-photo="false" class="w-100" />
                                                    @endif
                                                @endforeach
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="section pt-0">
            <div class="container">
                <div class="hmif-card p-4 p-lg-5 gs_reveal">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <h2 class="h5 display-font mb-2">Ingin tahu detail divisi &amp; programnya?</h2>
                            <p class="text-secondary mb-0">Halaman divisi memuat pengurus, penanggung jawab, program kerja, dan kegiatan terkait.</p>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <a href="{{ route('public.departments') }}" class="btn btn-primary rounded-pill px-4">Daftar Divisi</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="section">
            <div class="container">
                <div class="hmif-card p-5 text-center text-secondary">
                    Belum ada periode kepengurusan aktif. Struktur akan tampil otomatis setelah pengurus mengaktifkan satu periode
                    di HMIF Management System.
                </div>
            </div>
        </section>
    @endif
@endsection
