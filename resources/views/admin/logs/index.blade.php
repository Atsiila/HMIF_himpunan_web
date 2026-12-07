@extends('layouts.admin')

@section('title', 'Audit Log')
@section('page_title', 'Audit Log')

@section('content')
    <x-admin.header title="Audit Log Aktivitas" subtitle="Jejak baca-saja: siapa mengubah data apa, dari IP dan perangkat mana" />

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4"><x-admin.stat label="Total Entri" :value="$totalLog" icon="bi-clock-history" tone="navy" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Hari Ini" :value="$hariIni" icon="bi-calendar-day" tone="primary" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Pengguna Aktif 7 Hari" :value="$penggunaAktif" icon="bi-person-check" tone="info" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Deskripsi, IP, atau user agent" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="action" label="Aksi" :options="$actionOptions" :selected="$filters['action'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="modul" label="Modul" :options="$moduleOptions" :selected="$filters['modul'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="user" label="Pengguna" :options="$userOptions" :selected="$filters['user'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-1">
                <x-form.input name="date_from" label="Dari" type="date" :value="$filters['date_from'] ?? ''" col="mb-0" />
            </div>
            <div class="col-6 col-md-1">
                <x-form.input name="date_to" label="Sampai" type="date" :value="$filters['date_to'] ?? ''" col="mb-0" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Daftar Aktivitas">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>Objek</th>
                        <th>IP</th>
                        <th>Perangkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap small text-muted" title="{{ $log->created_at }}">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-circle" style="width:26px;height:26px;font-size:.7rem;">{{ $log->user?->initials ?? '?' }}</span>
                                    <span class="small">
                                        {{ $log->user?->name ?? 'Sistem / tamu' }}
                                        @if ($log->user?->roles->isNotEmpty())
                                            <div class="text-muted" style="font-size:.7rem">{{ $log->user->role_label }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge-soft badge-soft-{{ match ($log->action) { 'delete' => 'danger', 'create' => 'success', 'export' => 'warning', default => 'primary' } }}">{{ $log->action }}</span></td>
                            <td class="small">{{ Str::limit($log->description, 90) }}</td>
                            <td class="small text-muted text-nowrap">
                                @if ($log->subject_type)
                                    {{ $log->subject_type }}<span class="text-muted">#{{ $log->subject_id }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small text-muted text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                            <td class="small text-muted" style="max-width:220px">{{ Str::limit($log->user_agent ?? '—', 48) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-admin.empty icon="bi-clock-history" title="Belum ada aktivitas" text="Log akan terisi otomatis setiap ada perubahan data." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-3 border-top">{{ $logs->links() }}</div>
    </x-admin.card>
@endsection
