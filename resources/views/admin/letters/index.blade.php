@extends('layouts.admin')

@section('title', 'Agenda Surat')
@section('page_title', 'Administrasi Surat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss),
        // jadi status berikut dipetakan ke tone yang tersedia beserta labelnya.
        $badgeStatus = [
            'draft' => ['upcoming', 'Draft'],
            'processed' => ['in_progress', 'Diproses'],
        ];
    @endphp
    <x-admin.header title="Agenda Surat" subtitle="Pantau surat masuk, surat keluar, dan disposisi yang masih berjalan">
        @slot('actions')
            <a href="{{ route('admin.letters.incoming') }}" class="btn btn-sm btn-light"><i class="bi bi-envelope-arrow-up me-1"></i>Surat Masuk</a>
            <a href="{{ route('admin.letters.outgoing') }}" class="btn btn-sm btn-light"><i class="bi bi-envelope-arrow-down me-1"></i>Surat Keluar</a>
            <a href="{{ route('admin.documents.index') }}" class="btn btn-sm btn-light"><i class="bi bi-folder2-open me-1"></i>Arsip Dokumen</a>
            @permission('letters.manage')
                <a href="{{ route('admin.letters.categories') }}" class="btn btn-sm btn-light"><i class="bi bi-tag me-1"></i>Kategori Surat</a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2"><x-admin.stat label="Surat Masuk" :value="$incomingCount" icon="bi-envelope" tone="primary" /></div>
        <div class="col-6 col-lg-2"><x-admin.stat label="Surat Keluar" :value="$outgoingCount" icon="bi-send" tone="info" /></div>
        <div class="col-6 col-lg-2"><x-admin.stat label="Belum Didisposisi" :value="$newIncomingCount" icon="bi-inbox" tone="warning" /></div>
        <div class="col-6 col-lg-2"><x-admin.stat label="Draf Surat Keluar" :value="$draftOutgoingCount" icon="bi-pencil-square" tone="navy" /></div>
        <div class="col-6 col-lg-2"><x-admin.stat label="Telah Terkirim" :value="$sentOutgoingCount" icon="bi-check2-circle" tone="success" /></div>
        <div class="col-6 col-lg-2"><x-admin.stat label="Disposisi Open" :value="$pendingDispositionCount" icon="bi-list-task" tone="danger" /></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6">
            <x-admin.card title="Surat Masuk Terbaru" :actions="$newIncomingCount . ' surat belum didisposisi'" bodyClass="p-0">
                @if ($recentIncoming->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nomor / Perihal</th>
                                    <th>Asal Surat</th>
                                    <th>Diterima</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentIncoming as $letter)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.letters.incoming.show', $letter) }}" class="fw-semibold text-decoration-none text-dark small">{{ $letter->subject }}</a>
                                            <div class="text-muted" style="font-size:.72rem">{{ $letter->letter_number }}</div>
                                        </td>
                                        <td class="small">{{ Str::limit($letter->sender, 24) }}</td>
                                        <td class="small text-muted">{{ $letter->received_date?->translatedFormat('d M Y') }}</td>
                                        <td><x-status-badge :status="$badgeStatus[$letter->status][0] ?? $letter->status" :label="$badgeStatus[$letter->status][1] ?? null" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.letters.incoming.show', $letter) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-envelope" title="Belum ada surat masuk" text="Catat surat masuk pertama melalui menu Surat Masuk." />
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-6">
            <x-admin.card title="Surat Keluar Terbaru" bodyClass="p-0">
                @if ($recentOutgoing->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nomor / Perihal</th>
                                    <th>Tujuan</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentOutgoing as $letter)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.letters.outgoing.show', $letter) }}" class="fw-semibold text-decoration-none text-dark small">{{ $letter->subject }}</a>
                                            <div class="text-muted" style="font-size:.72rem">{{ $letter->letter_number }}</div>
                                        </td>
                                        <td class="small">{{ Str::limit($letter->recipient, 24) }}</td>
                                        <td class="small text-muted">{{ $letter->letter_date?->translatedFormat('d M Y') }}</td>
                                        <td><x-status-badge :status="$badgeStatus[$letter->status][0] ?? $letter->status" :label="$badgeStatus[$letter->status][1] ?? null" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.letters.outgoing.show', $letter) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-send" title="Belum ada surat keluar" text="Nomor surat keluar dibuat otomatis saat draf baru disusun." />
                @endif
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Disposisi yang Perlu Ditindaklanjuti" bodyClass="p-0">
        @if ($openDispositions->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Surat</th>
                            <th>Ditujukan</th>
                            <th>Dari</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($openDispositions as $disposition)
                            <tr>
                                <td class="small">
                                    @if ($disposition->letter)
                                        <a href="{{ route('admin.letters.incoming.show', $disposition->letter) }}" class="text-decoration-none fw-semibold">{{ $disposition->letter->subject }}</a>
                                        <div class="text-muted" style="font-size:.72rem">{{ $disposition->letter->letter_number }}</div>
                                    @else
                                        <span class="text-muted">Surat sudah dihapus</span>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $disposition->toMember?->full_name ?? '—' }}
                                    @if ($disposition->department)
                                        <div class="text-muted" style="font-size:.72rem">{{ $disposition->department->name }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $disposition->fromUser?->name ?? '—' }}</td>
                                <td><x-status-badge :status="$badgeStatus[$disposition->status][0] ?? $disposition->status" :label="$badgeStatus[$disposition->status][1] ?? null" /></td>
                                <td class="text-end">
                                    @permission('letters.disposition')
                                        <a href="{{ route('admin.letters.incoming.show', ['letter' => $disposition->incoming_letter_id]) }}#disposisi" class="btn btn-sm btn-light" title="Tindaklanjuti"><i class="bi bi-arrow-right-short"></i></a>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty icon="bi-check2-all" title="Tidak ada disposisi tertunda" text="Seluruh disposisi surat telah selesai." />
        @endif
    </x-admin.card>
@endsection
