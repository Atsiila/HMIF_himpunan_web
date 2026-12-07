@extends('layouts.member')

@section('title', 'Ringkasan Anggota')
@section('page_title', 'Area Anggota')

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-4">
            <x-admin.card title="Profil Saya">
                <div class="d-flex gap-3 align-items-center">
                    <img src="{{ $member->photo_url }}" alt="" width="64" height="64" class="rounded-circle object-fit-cover bg-light">
                    <div>
                        <div class="fw-bold">{{ $member->full_name }}</div>
                        <div class="small text-secondary">NIM {{ $member->nim }}</div>
                        <div class="small text-secondary">{{ $member->study_program }} · Angkatan {{ $member->batch }}</div>
                        <div class="mt-1"><x-status-badge :status="$member->status" /></div>
                    </div>
                </div>

                <hr>

                <div class="small text-secondary mb-1">Jabatan aktif — {{ $period?->name ?? 'belum ada periode aktif' }}</div>
                @forelse ($assignments as $assignment)
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                        <span class="fw-semibold">{{ $assignment->position->name }}</span>
                        <span class="text-secondary">{{ $assignment->position->department?->name ?? $assignment->position->division?->name ?? 'Pengurus' }}</span>
                    </div>
                @empty
                    <p class="small text-secondary mb-0">Belum memiliki jabatan aktif pada periode ini.</p>
                @endforelse

                <a href="{{ route('member.organization') }}" class="btn btn-sm btn-outline-primary w-100 mt-3">
                    <i class="bi bi-diagram-3 me-1"></i>Lihat Struktur Organisasi
                </a>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-8">
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <a href="{{ route('member.tasks') }}" class="text-decoration-none">
                        <x-admin.stat label="Tugas Aktif" :value="$taskCounts['todo'] + $taskCounts['in_progress'] + $taskCounts['review']"
                            icon="bi-kanban-fill" tone="primary" :hint="$taskOverdue.' lewat tenggat'" />
                    </a>
                </div>
                <div class="col-6 col-xl-3">
                    <a href="{{ route('member.events') }}" class="text-decoration-none">
                        <x-admin.stat label="Kegiatan Terdaftar" :value="$registrations->count()" icon="bi-calendar-check" tone="info" />
                    </a>
                </div>
                <div class="col-6 col-xl-3">
                    <a href="{{ route('member.dues') }}" class="text-decoration-none">
                        <x-admin.stat label="Iuran Belum Lunas" :value="$dueOpen" icon="bi-wallet2" tone="warning"
                            :hint="rupiah($dueOutstanding)" />
                    </a>
                </div>
                <div class="col-6 col-xl-3">
                    <a href="{{ route('member.announcements') }}" class="text-decoration-none">
                        <x-admin.stat label="Pengumuman Baru" :value="$announcementUnread" icon="bi-megaphone-fill" tone="navy" />
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-xl-6">
                    <x-admin.card title="Pengumuman Terbaru" :actions="$announcementUnread.' belum dibaca'">
                        @forelse ($announcements as $announcement)
                            <div class="d-flex justify-content-between gap-2 pb-2 mb-2 border-bottom">
                                <div>
                                    <div class="fw-semibold small {{ $announcement->reads->isEmpty() ? '' : 'text-secondary' }}">
                                        {{ $announcement->title }}
                                    </div>
                                    <div class="small text-secondary">
                                        {{ $announcement->published_at->format('d/m/Y') }} ·
                                        <x-status-badge :status="$announcement->priority" />
                                    </div>
                                </div>
                                @if ($announcement->reads->isEmpty())
                                    <form method="POST" action="{{ route('member.announcements.read', $announcement) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary py-0" title="Tandai dibaca"><i class="bi bi-check2"></i></button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <x-admin.empty icon="bi-megaphone" title="Belum ada pengumuman"
                                text="Pengumuman yang ditujukan untuk Anda akan tampil di sini." />
                        @endforelse

                        <a href="{{ route('member.announcements') }}" class="btn btn-sm btn-light w-100 mt-1">Semua pengumuman</a>
                    </x-admin.card>
                </div>

                <div class="col-12 col-xl-6">
                    <x-admin.card title="Tugas Berikutnya">
                        @forelse ($nextTasks as $task)
                            <div class="pb-2 mb-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="fw-semibold small">{{ $task->title }}</span>
                                    <x-status-badge :status="$task->priority" />
                                </div>
                                <div class="small text-secondary">
                                    {{ $task->column_label }} ·
                                    {{ $task->due_date ? 'tenggat '.$task->due_date->format('d/m/Y') : 'tanpa tenggat' }}
                                    @if ($task->program) · {{ $task->program->name }} @endif
                                </div>
                            </div>
                        @empty
                            <x-admin.empty icon="bi-clipboard-check" title="Tidak ada tugas" text="Anda tidak memiliki tugas yang menunggu." />
                        @endforelse

                        <a href="{{ route('member.tasks') }}" class="btn btn-sm btn-light w-100 mt-1">Buka papan tugas</a>
                    </x-admin.card>
                </div>

                <div class="col-12">
                    <x-admin.card title="Kegiatan yang Saya Ikuti" bodyClass="p-0">
                        @if ($registrations->isEmpty())
                            <x-admin.empty icon="bi-calendar-event" title="Belum ada pendaftaran"
                                text="Lihat kegiatan yang membuka pendaftaran di menu Kegiatan." />
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="text-small text-secondary">
                                            <th>Kegiatan</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Kode Peserta</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($registrations as $registration)
                                            <tr>
                                                <td class="fw-semibold small">{{ $registration->event?->title ?? 'Kegiatan terhapus' }}</td>
                                                <td class="small">{{ $registration->event?->start_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                                <td><x-status-badge :status="$registration->status" /></td>
                                                <td class="small"><code>{{ $registration->code }}</code></td>
                                                <td class="text-end">
                                                    @if ($registration->event)
                                                        <a href="{{ route('member.events.show', $registration->event->slug) }}"
                                                            class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-admin.card>
                </div>
            </div>
        </div>
    </div>
@endsection
