@extends('layouts.admin')

@section('title', $event->title)
@section('page_title', 'Kegiatan')

@section('content')
    <x-admin.header :title="$event->title" :subtitle="$event->location" back="{{ route('admin.events.index') }}">
        @slot('actions')
            @permission('events.attendance')
                <a href="{{ route('admin.events.participants', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-people me-1"></i>Peserta</a>
                <a href="{{ route('admin.events.attendance', $event) }}" class="btn btn-sm btn-primary"><i class="bi bi-qr-code-scan me-1"></i>Absensi</a>
                <a href="{{ route('admin.events.qr', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-qr-code me-1"></i>QR</a>
                <a href="{{ route('admin.events.rekap', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-clipboard-data me-1"></i>Rekap</a>
            @endpermission
            @permission('events.manage')
                <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.events.destroy', $event) }}" data-delete-name="{{ $event->title }}"><i class="bi bi-trash"></i></button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Detail Kegiatan" bodyClass="p-3 p-lg-4">
                @if ($event->cover)
                    <img src="{{ asset('storage/' . $event->cover) }}" class="img-fluid rounded mb-3" style="max-height:260px;object-fit:cover" alt="">
                @endif
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$event->status" />
                    <span class="badge badge-soft-{{ $event->registration_open ? 'success' : 'secondary' }}">
                        {{ $event->registration_open ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}
                    </span>
                    <span class="badge badge-soft-{{ $event->is_published ? 'info' : 'secondary' }}">
                        {{ $event->is_published ? 'Tayang di website' : 'Draft' }}
                    </span>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-sm-4">Mulai</dt><dd class="col-sm-8">{{ $event->start_at->translatedFormat('d F Y H:i') }}</dd>
                    <dt class="col-sm-4">Selesai</dt><dd class="col-sm-8">{{ $event->end_at ? $event->end_at->translatedFormat('d F Y H:i') : '—' }}</dd>
                    <dt class="col-sm-4">Lokasi</dt><dd class="col-sm-8">{{ $event->location ?: '—' }}</dd>
                    <dt class="col-sm-4">Program</dt><dd class="col-sm-8">{{ $event->program?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Departemen</dt><dd class="col-sm-8">{{ $event->department?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Batas Pendaftaran</dt><dd class="col-sm-8">{{ $event->registration_deadline ? $event->registration_deadline->translatedFormat('d M Y H:i') : '—' }}</dd>
                </dl>
                @if ($event->description)
                    <hr><p>{!! nl2br(e($event->description)) !!}</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Tugas Terkait" :actions="$event->tasks->count()">
                @forelse ($event->tasks as $task)
                    <a href="{{ route('admin.tasks.show', $task) }}" class="d-flex justify-content-between align-items-center text-decoration-none py-2 border-bottom">
                        <span class="small text-dark">{{ $task->title }}</span>
                        <x-status-badge :status="$task->column" />
                    </a>
                @empty
                    <x-admin.empty icon="bi-kanban" title="Belum ada tugas" />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Ringkasan Peserta">
                @php $used = $event->registrations_count; @endphp
                <div class="row text-center g-2">
                    <div class="col-6"><div class="stat-tile p-3"><div class="tile-value">{{ $event->registrations_count }}</div><div class="tile-label">Pendaftar</div></div></div>
                    <div class="col-6"><div class="stat-tile p-3"><div class="tile-value text-success">{{ $event->attendances_count }}</div><div class="tile-label">Hadir</div></div></div>
                </div>
                @if ($event->capacity)
                    <div class="mt-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Kapasitas terpakai</span>
                            <span>{{ $used }}/{{ $event->capacity }}</span>
                        </div>
                        <div class="progress" style="height:8px">
                            <div class="progress-bar {{ $used >= $event->capacity ? 'bg-danger' : 'bg-primary' }}" style="width: {{ min(100, round($used / $event->capacity * 100)) }}%"></div>
                        </div>
                        @if ($isFull = $used >= $event->capacity)
                            <div class="text-danger small mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Kapasitas penuh.</div>
                        @endif
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Galeri" :actions="$event->albums->count()">
                @forelse ($event->albums as $album)
                    <div class="small py-1 border-bottom">{{ $album->title }}</div>
                @empty
                    <p class="text-muted small mb-0">Belum ada album galeri.</p>
                @endforelse
            </x-admin.card>
        </div>
    </div>
@endsection
