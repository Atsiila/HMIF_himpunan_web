@extends('layouts.admin')

@section('title', 'Pengumuman Internal')
@section('page_title', 'Pengumuman Internal')

@section('content')
    <x-admin.header title="Pengumuman Internal" subtitle="Kirim pemberitahuan ke pengurus, departemen, divisi, atau satu angkatan.">
        @slot('actions')
            @permission('announcements.manage')
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-megaphone me-1"></i>Buat Pengumuman
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Pengumuman" :value="$announcements->total()" icon="bi-megaphone" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Dibaca Anggota" :value="$totalReads" icon="bi-eye-check" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Prioritas Mendesak" :value="$urgentTotal" icon="bi-exclamation-triangle" tone="danger" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Belum Ada Pembaca" :value="$noReaderTotal" icon="bi-inbox" tone="warning" /></div>
    </div>

    <x-admin.card title="Daftar Pengumuman" bodyClass="p-0">
        <form method="GET" action="{{ route('admin.announcements.index') }}" class="row g-2 p-3 pb-0 align-items-end">
            <div class="col-12 col-md-4">
                <x-form.input name="q" label="Cari" placeholder="Judul atau isi pengumuman" :value="request('q')" col="" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="audience" label="Sasaran" :options="$audiences" :selected="request('audience')" col="" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="priority" label="Prioritas" :options="$priorities" :selected="request('priority')" col="" />
            </div>
            <div class="col-6 col-md-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" value="1" id="belum_dibaca" name="belum_dibaca" @checked(request('belum_dibaca'))>
                    <label class="form-check-label small" for="belum_dibaca">Belum ada yang membaca</label>
                </div>
            </div>
            <div class="col-6 col-md-1 d-grid mb-3">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-funnel"></i></button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-small text-secondary">
                        <th>Judul</th>
                        <th>Sasaran</th>
                        <th>Prioritas</th>
                        <th>Diterbitkan</th>
                        <th>Kedaluwarsa</th>
                        <th class="text-center">Pembaca</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $announcement)
                        <tr>
                            <td>
                                <a href="{{ route('admin.announcements.show', $announcement) }}" class="fw-semibold text-decoration-none">
                                    {{ $announcement->title }}
                                </a>
                                <div class="text-secondary small">{{ Str::limit(strip_tags($announcement->content), 70) }}</div>
                            </td>
                            <td>
                                <span class="badge badge-soft-info">{{ $audiences[$announcement->audience] ?? $announcement->audience }}</span>
                                @if ($announcement->audience === 'departemen')
                                    <div class="small text-secondary">{{ $departmentNames[$announcement->department_id] ?? '—' }}</div>
                                @elseif ($announcement->audience === 'divisi')
                                    <div class="small text-secondary">{{ $divisionNames[$announcement->division_id] ?? '—' }}</div>
                                @elseif ($announcement->audience === 'angkatan')
                                    <div class="small text-secondary">Angkatan {{ $announcement->batch }}</div>
                                @endif
                            </td>
                            <td><x-status-badge :status="$announcement->priority" /></td>
                            <td class="small">{{ $announcement->published_at->format('d/m/Y H:i') }}</td>
                            <td class="small">
                                @if ($announcement->expires_at)
                                    {{ $announcement->expires_at->format('d/m/Y') }}
                                    @if ($announcement->expires_at->isPast())
                                        <x-status-badge status="closed" label="Kadaluarsa" />
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.announcements.show', $announcement) }}" class="text-decoration-none fw-semibold">
                                    {{ $announcement->reads_count }}
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.announcements.show', $announcement) }}" class="btn btn-outline-secondary" title="Detail &amp; daftar pembaca">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @permission('announcements.manage')
                                        <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn btn-outline-secondary" title="Ubah">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger"
                                            data-delete-url="{{ route('admin.announcements.destroy', $announcement) }}"
                                            data-delete-name="pengumuman ini" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endpermission
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-admin.empty icon="bi-megaphone" title="Belum ada pengumuman"
                                    text="Buat pengumuman pertama agar notifikasi masuk ke akun sasaran." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-3 py-2">{{ $announcements->links() }}</div>
    </x-admin.card>
@endsection
