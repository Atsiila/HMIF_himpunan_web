@extends('layouts.admin')

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi')

@section('content')
    <x-admin.header title="Notifikasi Saya">
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-sm btn-light"><i class="bi bi-check2-all me-1"></i>Tandai semua dibaca</button>
            </form>
        </x-slot:actions>
    </x-admin.header>

    <x-admin.card bodyClass="p-0">
        @forelse ($notifications as $notification)
            <div class="d-flex gap-3 p-3 border-bottom {{ $notification->read_at ? '' : 'bg-primary-subtle' }}">
                <span class="avatar-circle flex-shrink-0" style="width:38px;height:38px">
                    <i class="bi {{ $notification->icon ?: 'bi-bell' }}"></i>
                </span>
                <div class="flex-grow-1">
                    <div class="d-flex align-items-start gap-2">
                        <a href="{{ $notification->url ?? '#' }}" class="fw-semibold text-decoration-none">{{ $notification->title }}</a>
                        @unless ($notification->read_at)
                            <span class="badge badge-soft-primary ms-auto">Baru</span>
                        @endunless
                    </div>
                    @if ($notification->body)
                        <div class="small text-muted mt-1">{{ $notification->body }}</div>
                    @endif
                    <div class="small text-muted mt-1">{{ $notification->created_at->diffForHumans() }}</div>
                </div>
                @unless ($notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}" class="flex-shrink-0">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-light" title="Tandai sudah dibaca"><i class="bi bi-check2"></i></button>
                    </form>
                @endunless
            </div>
        @empty
            <x-admin.empty icon="bi-bell-slash" title="Belum ada notifikasi" text="Notifikasi muncul saat ada tugas, pengumuman, pendaftaran, atau persetujuan yang melibatkan Anda." />
        @endforelse

        <div class="p-3 border-top">{{ $notifications->links() }}</div>
    </x-admin.card>
@endsection
