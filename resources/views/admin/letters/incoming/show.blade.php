@extends('layouts.admin')

@section('title', 'Surat Masuk ' . $letter->letter_number)
@section('page_title', 'Administrasi Surat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss),
        // jadi status berikut dipetakan ke tone yang tersedia beserta labelnya.
        $badgeStatus = ['processed' => ['in_progress', 'Diproses']];
    @endphp
    <x-admin.header :title="$letter->subject" :subtitle="'Surat masuk dari ' . $letter->sender" back="{{ route('admin.letters.incoming') }}">
        @slot('actions')
            @if ($letter->file_path)
                <a href="{{ route('admin.letters.incoming.show', ['letter' => $letter, 'unduh' => 1]) }}" class="btn btn-sm btn-light">
                    <i class="bi bi-download me-1"></i>Unduh Lampiran
                </a>
            @endif
            @permission('letters.manage')
                <a href="{{ route('admin.letters.incoming.edit', $letter) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.letters.incoming.destroy', $letter) }}" data-delete-name="surat {{ $letter->letter_number }}">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Data Surat" bodyClass="p-3 p-lg-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$letter->status" />
                    @if ($letter->category)
                        <span class="badge badge-soft-info">{{ $letter->category->name }}</span>
                    @endif
                    @if ($letter->file_path)
                        <span class="badge badge-soft-primary"><i class="bi bi-paperclip me-1"></i>Ada lampiran</span>
                    @endif
                </div>

                <dl class="row small mb-0">
                    <dt class="col-sm-4">Nomor surat (pengirim)</dt>
                    <dd class="col-sm-8"><code>{{ $letter->letter_number }}</code></dd>
                    <dt class="col-sm-4">Nomor referensi</dt>
                    <dd class="col-sm-8">{{ $letter->reference_number ?: '—' }}</dd>
                    <dt class="col-sm-4">Asal surat</dt>
                    <dd class="col-sm-8">{{ $letter->sender }}</dd>
                    <dt class="col-sm-4">Tanggal surat</dt>
                    <dd class="col-sm-8">{{ $letter->letter_date?->translatedFormat('d F Y') }}</dd>
                    <dt class="col-sm-4">Tanggal diterima</dt>
                    <dd class="col-sm-8">{{ $letter->received_date?->translatedFormat('d F Y') }}</dd>
                    <dt class="col-sm-4">Dicatat oleh</dt>
                    <dd class="col-sm-8">{{ $letter->creator?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Dibuat di sistem</dt>
                    <dd class="col-sm-8">{{ $letter->created_at->translatedFormat('d F Y H:i') }}</dd>
                </dl>

                @if ($letter->description)
                    <div class="mt-3 pt-3 border-top">
                        <div class="small fw-semibold mb-1">Ringkasan isi surat</div>
                        <div class="small">{!! nl2br(e($letter->description)) !!}</div>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Riwayat Disposisi" :actions="$letter->dispositions->count() . ' catatan'" bodyClass="p-3 p-lg-4">
                @forelse ($letter->dispositions->sortByDesc('created_at') as $disposition)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="small fw-semibold">
                                <i class="bi bi-arrow-right-circle text-primary me-1"></i>
                                {{ $disposition->toMember?->full_name ?? 'Anggota tidak ditentukan' }}
                                @if ($disposition->department)
                                    <span class="text-muted">· {{ $disposition->department->name }}</span>
                                @endif
                            </div>
                            <x-status-badge :status="$badgeStatus[$disposition->status][0] ?? $disposition->status" :label="$badgeStatus[$disposition->status][1] ?? null" />
                        </div>

                        @if ($disposition->note)
                            <div class="small mb-2">{!! nl2br(e($disposition->note)) !!}</div>
                        @endif

                        <div class="text-muted" style="font-size:.72rem">
                            Dari {{ $disposition->fromUser?->name ?? '—' }} · {{ $disposition->created_at->translatedFormat('d M Y H:i') }}
                        </div>

                        @permission('letters.disposition')
                            <form method="POST" action="{{ route('admin.letters.dispositions.update', $disposition) }}" class="d-flex flex-wrap gap-2 align-items-end mt-2">
                                @csrf
                                @method('PATCH')
                                <div style="min-width:170px">
                                    <x-form.select name="status" label="Ubah status" :options="['pending' => 'Menunggu', 'processed' => 'Diproses', 'done' => 'Selesai']"
                                        :selected="$disposition->status" placeholder="false" col="mb-0" />
                                </div>
                                <div class="flex-grow-1" style="min-width:220px">
                                    <x-form.input name="note" label="Catatan lanjutan" :value="$disposition->note" placeholder="Tindak lanjut yang sudah dilakukan" col="mb-0" />
                                </div>
                                <button class="btn btn-sm btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button>
                            </form>
                        @endpermission
                    </div>
                @empty
                    <x-admin.empty icon="bi-arrow-right-circle" title="Belum ada disposisi"
                        text="Surat ini belum diteruskan kepada anggota atau departemen mana pun." />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            <x-admin.card title="Beri Disposisi" bodyClass="p-3 p-lg-4">
                @permission('letters.disposition')
                    <div id="disposisi"></div>
                    <form method="POST" action="{{ route('admin.letters.dispositions.store', $letter) }}" data-validate>
                        @csrf
                        <x-form.select name="to_member_id" label="Diteruskan ke Anggota" :options="$memberOptions" hint="Pilih anggota, departemen, atau keduanya." />
                        <x-form.select name="department_id" label="Diteruskan ke Departemen" :options="$departmentOptions" />
                        <x-form.textarea name="note" label="Catatan Disposisi" :rows="4" placeholder="mis. Mohon disiapkan tanggapan sebelum rapat pleno." />
                        <x-form.select name="status" label="Status Awal" :options="['pending' => 'Menunggu', 'processed' => 'Diproses', 'done' => 'Selesai']" selected="pending" placeholder="false" />
                        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-send-check me-1"></i>Simpan Disposisi &amp; Beri Tahu Penerima</button>
                    </form>
                @else
                    <p class="small text-muted mb-0">Hanya pemegang hak <em>Memberi disposisi</em> yang dapat meneruskan surat ini.</p>
                @endpermission
            </x-admin.card>

            <x-admin.card title="Keamanan Berkas" bodyClass="p-3 p-lg-4">
                <p class="small text-muted mb-0">
                    Lampiran surat disimpan pada penyimpanan internal (disk <code>local</code>) dan tidak tersedia sebagai URL publik.
                    Unduhan hanya dapat dilakukan dari halaman ini oleh pengguna dengan hak <em>Melihat surat</em>.
                </p>
            </x-admin.card>
        </div>
    </div>
@endsection
