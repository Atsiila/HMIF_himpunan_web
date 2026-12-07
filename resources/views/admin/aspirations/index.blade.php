@extends('layouts.admin')

@section('title', 'Aspirasi & Pengaduan')
@section('page_title', 'Aspirasi')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss).
        $badgeStatus = ['closed' => ['completed', 'Ditutup']];
    @endphp
    <x-admin.header title="Aspirasi, Kritik, Saran &amp; Pengaduan" subtitle="Identitas pelapor anonim tidak pernah ditampilkan pada layar ini" />

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Masuk" :value="$totalSemua" icon="bi-chat-quote" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Belum Ditanggapi" :value="$totalBelumDitanggapi" icon="bi-hourglass-split" tone="warning" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Status Baru" :value="$totalBaru" icon="bi-stars" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Tertulis Anonim" :value="$totalAnonim" icon="bi-person-vcard" tone="navy" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Judul atau isi aspirasi" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" :options="$statusOptions" :selected="$filters['status'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kategori" label="Kategori" :options="$kategoriOptions" :selected="$filters['kategori'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="departemen" label="Departemen" :options="$departmentOptions" :selected="$filters['departemen'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="anonim" label="Pelapor" :options="['1' => 'Anonim', '0' => 'Membuka diri']" :selected="$filters['anonim'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.aspirations.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$aspirations->total() . ' aspirasi'" bodyClass="p-0">
        @if ($aspirations->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Perihal</th>
                            <th>Kategori</th>
                            <th>Pelapor</th>
                            <th>Departemen</th>
                            <th>Tanggapan</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aspirations as $aspiration)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.aspirations.show', $aspiration) }}" class="fw-semibold text-decoration-none text-dark small">{{ $aspiration->title }}</a>
                                    <div class="text-muted" style="font-size:.72rem">{{ Str::limit(strip_tags((string) $aspiration->content), 64) }}</div>
                                </td>
                                <td><span class="badge badge-soft-info">{{ ucfirst($aspiration->category) }}</span></td>
                                <td class="small">
                                    @if ($aspiration->is_anonymous)
                                        <span class="badge badge-soft-info">Tertulis anonim</span>
                                    @else
                                        {{ $aspiration->member?->full_name ?: ($aspiration->name ?: '—') }}
                                    @endif
                                </td>
                                <td class="small">{{ $aspiration->department?->name ?? '—' }}</td>
                                <td class="small text-muted">{{ $aspiration->responses_count }}</td>
                                <td><x-status-badge :status="$badgeStatus[$aspiration->status][0] ?? $aspiration->status" :label="$badgeStatus[$aspiration->status][1] ?? null" /></td>
                                <td class="small text-muted">{{ $aspiration->created_at->translatedFormat('d M Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.aspirations.show', $aspiration) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $aspirations->links() }}</div>
        @else
            <x-admin.empty icon="bi-chat-quote" title="Belum ada aspirasi" text="Pengajuan dari formulir website dan area anggota akan muncul di sini." />
        @endif
    </x-admin.card>
@endsection
