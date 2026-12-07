@extends('layouts.member')

@section('title', 'Rapat Saya')
@section('page_title', 'Undangan Rapat')

@section('content')
    <x-admin.header title="Rapat" subtitle="Rapat yang menarget Anda lewat daftar peserta atau lewat departemen tempat Anda duduk." />

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4"><x-admin.stat label="Total Undangan" :value="$meetings->count()" icon="bi-people" tone="navy" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Sudah Dikonfirmasi" :value="$confirmedCount" icon="bi-check2-circle" tone="success" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Rapat Menunggu" :value="$upcomingCount" icon="bi-hourglass-split" tone="warning" /></div>
    </div>

    @if ($meetings->isEmpty())
        <x-admin.card>
            <x-admin.empty icon="bi-calendar2-x" title="Belum ada undangan rapat"
                text="Undangan rapat untuk Anda (atau untuk departemen Anda) akan muncul di halaman ini." />
        </x-admin.card>
    @else
        <div class="row g-4">
            @foreach ($meetings as $item)
                @php $meeting = $item['meeting']; @endphp
                <div class="col-12 col-xl-6">
                    <x-admin.card :title="$meeting->title"
                        :actions="$meeting->scheduled_at->format('d M Y H:i')">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <x-status-badge :status="$meeting->status" />
                            <span class="badge badge-soft-{{ $item['status'] === 'confirmed' ? 'success' : ($item['status'] === 'attended' ? 'primary' : 'warning') }}">
                                Undangan: {{ $item['status'] === 'confirmed' ? 'sudah hadir' : ($item['status'] === 'attended' ? 'hadir tercatat' : ($item['status'] === 'absent' ? 'tidak hadir' : 'menunggu konfirmasi')) }}
                            </span>
                            @if ($meeting->department)
                                <span class="badge badge-soft-info">{{ $meeting->department->name }}</span>
                            @endif
                        </div>

                        @if ($meeting->agenda)
                            <div class="small fw-semibold mb-1">Agenda</div>
                            <p class="small" style="white-space: pre-line;">{{ $meeting->agenda }}</p>
                        @endif

                        <div class="row g-2 small text-secondary">
                            <div class="col-6">
                                <i class="bi bi-geo-alt me-1"></i>{{ $meeting->location ?? 'Belum ditentukan' }}
                            </div>
                            <div class="col-6">
                                @if ($meeting->online_link)
                                    <i class="bi bi-camera-video me-1"></i>
                                    <a href="{{ $meeting->online_link }}" target="_blank" rel="noopener noreferrer">Tautan daring</a>
                                @else
                                    <i class="bi bi-camera-video-off me-1"></i>tanpa tautan daring
                                @endif
                            </div>
                        </div>

                        <div class="mt-3">
                            @if ($item['can_confirm'])
                                <form method="POST" action="{{ route('member.meetings.confirm', $meeting) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-hand-thumbs-up me-1"></i>Konfirmasi Hadir
                                    </button>
                                </form>
                            @else
                                <div class="alert alert-light border small mb-0">
                                    <i class="bi bi-info-circle me-1"></i>{{ $item['reason'] ?? 'Konfirmasi tidak tersedia.' }}
                                </div>
                            @endif
                        </div>
                    </x-admin.card>
                </div>
            @endforeach
        </div>
    @endif
@endsection
