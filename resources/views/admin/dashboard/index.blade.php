@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 mb-1">Halo, {{ Str::before($user->name, ' ') }} 👋</h1>
            <p class="text-secondary small mb-0">
                <i class="bi bi-calendar-range me-1"></i>
                {{ $period?->name ?? 'Belum ada periode aktif' }}
                @if ($period)
                    · {{ \Carbon\Carbon::parse($period->start_date)->translatedFormat('d M Y') }}
                    – {{ \Carbon\Carbon::parse($period->end_date)->translatedFormat('d M Y') }}
                @endif
            </p>
        </div>
        @if (count($quickActions))
            <div class="d-flex flex-wrap gap-2">
                @foreach ($quickActions as $action)
                    <a href="{{ route($action['route']) }}" class="btn btn-sm btn-primary rounded-pill">
                        <i class="bi {{ $action['icon'] }} me-1"></i>{{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Tile statistik --}}
    <div class="row g-3 mb-4">
        @forelse ($stats as $tile)
            <div class="col-6 col-lg-3">
                <a href="{{ route($tile['route']) }}" class="text-decoration-none">
                    <x-admin.stat :label="$tile['label']" :value="$tile['value']" :icon="$tile['icon']" :tone="$tile['tone']" />
                </a>
            </div>
        @empty
            <div class="col-12">
                <x-admin.empty icon="bi-emoji-neutral" title="Tidak ada ringkasan" text="Akun Anda belum memiliki hak akses data untuk ditampilkan di sini." />
            </div>
        @endforelse
    </div>

    {{-- Grafik Chart.js --}}
    <div class="row g-3 mb-4">
        @foreach ($charts as $chart)
            <div class="col-12 {{ count($charts) > 1 ? 'col-xl-4' : 'col-xl-6' }}">
                <x-admin.card :title="$chart['title']" bodyClass="p-3">
                    <div style="height: 260px; position: relative;">
                        <canvas data-chart="{{ json_encode($chart['config']) }}"></canvas>
                    </div>
                </x-admin.card>
            </div>
        @endforeach
    </div>

    {{-- Panel informasi --}}
    <div class="row g-3">
        <div class="col-12 col-xl-4">
            <x-admin.card title="Tugas Saya" actions="{{ $myTasks->count() }} aktif">
                @forelse ($myTasks as $task)
                    <a href="{{ route('admin.tasks.show', $task) }}" class="d-flex justify-content-between align-items-center text-decoration-none py-2 border-bottom">
                        <div>
                            <div class="small fw-semibold text-dark">{{ Str::limit($task->title, 40) }}</div>
                            <div class="text-muted" style="font-size:.75rem">{{ $task->program?->name ?? 'Tanpa program' }}</div>
                        </div>
                        <x-status-badge :status="$task->priority" />
                    </a>
                @empty
                    <x-admin.empty icon="bi-check2-all" title="Tidak ada tugas" text="Semua tugas Anda sudah selesai atau belum ada penugasan." />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-4">
            <x-admin.card title="Pengumuman Terbaru" actions="{{ $announcements->count() }}">
                @forelse ($announcements as $announcement)
                    <a href="{{ route('admin.announcements.show', $announcement) }}" class="d-block text-decoration-none py-2 border-bottom">
                        <div class="d-flex justify-content-between">
                            <span class="small fw-semibold text-dark">{{ Str::limit($announcement->title, 42) }}</span>
                            <x-status-badge :status="$announcement->priority" :label="Str::title($announcement->priority)" />
                        </div>
                        <div class="text-muted" style="font-size:.75rem">{{ $announcement->published_at->translatedFormat('d M Y H:i') }}</div>
                    </a>
                @empty
                    <x-admin.empty icon="bi-megaphone" title="Belum ada pengumuman" />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-4">
            <x-admin.card title="Aktivitas Terakhir">
                @forelse ($activities as $log)
                    <div class="d-flex gap-2 py-2 border-bottom">
                        <span class="avatar-circle" style="width:30px;height:30px;font-size:.72rem;">{{ $log->user?->initials ?? '?' }}</span>
                        <div class="flex-grow-1">
                            <div class="small text-dark">{{ $log->description }}</div>
                            <div class="text-muted" style="font-size:.72rem">
                                {{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-clock-history" title="Belum ada aktivitas" />
                @endforelse
            </x-admin.card>
        </div>
    </div>

    {{-- Notifikasi --}}
    <div class="row g-3 mt-1">
        <div class="col-12">
            <x-admin.card title="Notifikasi" actions="{{ $notifications->count() }}">
                @forelse ($notifications as $notification)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <i class="bi {{ $notification->icon }} text-primary me-1"></i>
                            <span class="small fw-semibold">{{ $notification->title }}</span>
                            <div class="text-muted small">{{ $notification->body }}</div>
                        </div>
                        <span class="text-muted" style="font-size:.72rem">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <x-admin.empty icon="bi-bell" title="Belum ada notifikasi" />
                @endforelse
            </x-admin.card>
        </div>
    </div>
@endsection
