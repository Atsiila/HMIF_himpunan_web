@extends('layouts.admin')

@section('title', $announcement->title)
@section('page_title', 'Pengumuman Internal')

@section('content')
    <x-admin.header :title="$announcement->title" subtitle="Rincian pengumuman dan daftar pembaca."
        :back="route('admin.announcements.index')">
        @slot('actions')
            @permission('announcements.manage')
                <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Ubah
                </a>
                <button type="button" class="btn btn-outline-danger btn-sm"
                    data-delete-url="{{ route('admin.announcements.destroy', $announcement) }}"
                    data-delete-name="pengumuman ini">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Isi Pengumuman">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$announcement->priority" />
                    <span class="badge badge-soft-info">{{ $audiences[$announcement->audience] ?? $announcement->audience }}</span>
                    @if ($announcement->expires_at)
                        <span class="badge badge-soft-{{ $announcement->expires_at->isPast() ? 'danger' : 'success' }}">
                            {{ $announcement->expires_at->isPast() ? 'Kadaluarsa ' : 'Berlaku s/d ' }}{{ $announcement->expires_at->format('d/m/Y H:i') }}
                        </span>
                    @endif
                </div>

                {{-- Konten sudah dibersihkan lewat App\Support\Html saat disimpan. --}}
                <div class="announcement-body">{!! \App\Support\Html::sanitize($announcement->content) !!}</div>

                @if ($announcement->attachment)
                    <hr>
                    <a href="{{ asset('storage/'.$announcement->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-paperclip me-1"></i>{{ basename($announcement->attachment) }}
                    </a>
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Ringkasan">
                <ul class="list-unstyled small mb-0">
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-secondary">Sasaran</span><span class="fw-semibold">{{ $targetLabel }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-secondary">Dikirim pada</span><span class="fw-semibold">{{ $announcement->published_at->format('d/m/Y H:i') }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-secondary">Penerima notifikasi</span><span class="fw-semibold">{{ $totalRecipients }} akun</span>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-secondary">Sudah dibaca</span>
                        <span class="fw-semibold">{{ $announcement->reads->count() }} dari {{ $totalRecipients }} akun</span>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <span class="text-secondary">Pembuat</span><span class="fw-semibold">{{ $announcement->reader?->name ?? '—' }}</span>
                    </li>
                </ul>
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Daftar Pembaca" :actions="$announcement->reads->count().' orang sudah membaca'" bodyClass="p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-small text-secondary">
                        <th>Pengguna</th>
                        <th>Email</th>
                        <th>Dibaca pada</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcement->reads->sortByDesc('read_at') as $read)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-circle" style="width:30px;height:30px;font-size:.75rem;">{{ $read->user?->initials ?? '?' }}</span>
                                    <span class="fw-semibold">{{ $read->user?->name ?? 'Akun terhapus' }}</span>
                                </div>
                            </td>
                            <td class="small">{{ $read->user?->email ?? '—' }}</td>
                            <td class="small">{{ $read->read_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <x-admin.empty icon="bi-eye-slash" title="Belum ada yang membaca"
                                    text="Pengumuman baru saja dikirim; coba lagi beberapa saat." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection
