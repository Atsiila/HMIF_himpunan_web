@extends('layouts.admin')

@section('title', $meeting->title)
@section('page_title', 'Rapat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss) dan
        // ejaan 'canceled' pada basis data, jadi status dipetakan ke tone yang tersedia.
        $badgeStatus = [
            'canceled' => ['cancelled', 'Dibatalkan'],
            'invited' => ['planned', 'Diundang'],
        ];
    @endphp
    <x-admin.header :title="$meeting->title" :subtitle="'Jadwal ' . optional($meeting->scheduled_at)->translatedFormat('d F Y H:i')" back="{{ route('admin.meetings.index') }}">
        @slot('actions')
            @permission('meetings.manage')
                <a href="{{ route('admin.meetings.edit', $meeting) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.meetings.destroy', $meeting) }}" data-delete-name="rapat {{ $meeting->title }}">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Agenda &amp; Informasi" bodyClass="p-3 p-lg-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$badgeStatus[$meeting->status][0] ?? $meeting->status" :label="$badgeStatus[$meeting->status][1] ?? null" />
                    @if ($meeting->department)
                        <span class="badge badge-soft-info">{{ $meeting->department->name }}</span>
                    @endif
                    @if ($meeting->period)
                        <span class="badge badge-soft-primary">{{ $meeting->period->name }}</span>
                    @endif
                </div>

                <dl class="row small mb-3">
                    <dt class="col-sm-4">Mulai</dt><dd class="col-sm-8">{{ optional($meeting->scheduled_at)->translatedFormat('d F Y H:i') }}</dd>
                    <dt class="col-sm-4">Selesai</dt><dd class="col-sm-8">{{ optional($meeting->ended_at)->translatedFormat('d F Y H:i') ?: '—' }}</dd>
                    <dt class="col-sm-4">Lokasi</dt><dd class="col-sm-8">{{ $meeting->location ?: '—' }}</dd>
                    <dt class="col-sm-4">Tautan daring</dt>
                    <dd class="col-sm-8">
                        @if ($meeting->online_link)
                            <a href="{{ $meeting->online_link }}" target="_blank" rel="noopener" class="text-break">{{ $meeting->online_link }}</a>
                        @else — @endif
                    </dd>
                    <dt class="col-sm-4">Program terkait</dt><dd class="col-sm-8">{{ $meeting->program?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Dijadwalkan oleh</dt><dd class="col-sm-8">{{ $meeting->creator?->name ?? '—' }}</dd>
                </dl>

                <div class="border-top pt-3">
                    <div class="small fw-semibold mb-1">Agenda pembahasan</div>
                    @if ($meeting->agenda)
                        <div class="small">{!! nl2br(e($meeting->agenda)) !!}</div>
                    @else
                        <div class="small text-muted">Agenda belum dituliskan.</div>
                    @endif
                </div>
            </x-admin.card>

            <x-admin.card title="Notulen" :actions="$meeting->minutes ? 'disahkan ' . optional($meeting->minutes->approved_at)->translatedFormat('d M Y') : 'belum ada'" bodyClass="p-3 p-lg-4">
                @if ($meeting->minutes)
                    <div class="small mb-3">{!! nl2br(e($meeting->minutes->content)) !!}</div>
                    @if ($meeting->minutes->decisions)
                        <div class="alert alert-light border small mb-0" role="alert">
                            <div class="fw-semibold mb-1"><i class="bi bi-check2-square me-1"></i>Kesimpulan / keputusan</div>
                            {!! nl2br(e($meeting->minutes->decisions)) !!}
                        </div>
                    @endif
                    <div class="text-muted mt-2" style="font-size:.72rem">
                        Pencatat: {{ $meeting->minutes->noteTaker?->full_name ?? '—' }} ·
                        dibuat {{ $meeting->minutes->created_at->translatedFormat('d M Y H:i') }}
                    </div>
                @else
                    <x-admin.empty icon="bi-journal-text" title="Notulen belum ditulis" text="Simpan notulen agar hasil rapat terdokumentasi." />
                @endif

                @permission('meetings.manage')
                    <form method="POST" action="{{ route('admin.meetings.minutes.store', $meeting) }}" class="mt-3 pt-3 border-top" data-validate>
                        @csrf
                        <div class="small fw-semibold mb-2">{{ $meeting->minutes ? 'Perbarui Notulen' : 'Tulis Notulen' }} — {{ $meeting->title }}</div>
                        <x-form.textarea name="content" label="Isi Notulen" :rows="6" required
                            :value="$meeting->minutes?->content" placeholder="Jalannya pembahasan, pihak yang menyampaikan, dan catatan penting." />
                        <x-form.textarea name="decisions" label="Kesimpulan / Keputusan" :rows="3"
                            :value="$meeting->minutes?->decisions" placeholder="Daftar kesepakatan yang dihasilkan rapat." />
                        <div class="row g-2">
                            <div class="col-12 col-md-7">
                                <x-form.select name="note_taker" label="Pencatat Notulen" :options="$members"
                                    :selected="$meeting->minutes?->note_taker ?? ($meeting->creator?->member?->id ?? '')" placeholder="Diri sendiri / belum ditentukan" />
                            </div>
                            <div class="col-12 col-md-5 d-flex align-items-end">
                                <x-form.switch name="sahkan" label="Status pengesahan" text="Tandai notulen telah disahkan" :checked="$meeting->minutes?->approved_at !== null" col="mb-0" />
                            </div>
                        </div>
                        <div class="form-text small mb-2">Judul notulen mengikuti judul rapat; tabel notulen menyimpan isi &amp; keputusan.</div>
                        <button class="btn btn-sm btn-primary"><i class="bi bi-journal-plus me-1"></i>Simpan Notulen</button>
                    </form>
                @endpermission
            </x-admin.card>

            <x-admin.card title="Lampiran Rapat" :actions="$meeting->attachments->count() . ' berkas'" bodyClass="p-3 p-lg-4">
                @forelse ($meeting->attachments as $attachment)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <span class="small">
                            <i class="bi bi-paperclip me-1"></i>
                            <a href="{{ route('admin.meetings.show', ['meeting' => $meeting, 'lampiran' => $attachment->id]) }}" class="text-decoration-none">{{ $attachment->name }}</a>
                            <span class="text-muted">({{ number_format($attachment->size / 1024, 1) }} KB)</span>
                        </span>
                        <span class="small text-muted">{{ $attachment->created_at->translatedFormat('d M Y') }}</span>
                    </div>
                @empty
                    <x-admin.empty icon="bi-paperclip" title="Belum ada lampiran" text="Materi, daftar hadir, atau dokumentasi dapat diunggah di bawah." />
                @endforelse

                @permission('meetings.manage')
                    <form method="POST" action="{{ route('admin.meetings.attachments.store', $meeting) }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-3 pt-3 border-top">
                        @csrf
                        <div class="col-12 col-md-4">
                            <x-form.input name="name" label="Nama Lampiran" placeholder="Opsional, mis. Materi Rapat" col="mb-0" />
                        </div>
                        <div class="col-12 col-md-5">
                            <x-form.file name="file" label="Berkas" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                hint="Tersimpan di penyimpanan internal." col="mb-0" />
                        </div>
                        <div class="col-12 col-md-3">
                            <button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i>Unggah</button>
                        </div>
                    </form>
                @endpermission
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            <x-admin.card title="Peserta &amp; Absensi" :actions="$pesertaHadir . ' hadir dari ' . $meeting->participants->count() . ' terdaftar'" bodyClass="p-3 p-lg-4">
                @if ($meeting->participants->count())
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Status</th>
                                    <th>Catat waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($meeting->participants->sortBy(fn ($p) => $p->member?->full_name ?? '') as $participant)
                                    <tr>
                                        <td class="small">{{ $participant->member?->full_name ?? 'Anggota terhapus' }}</td>
                                        <td><x-status-badge :status="$badgeStatus[$participant->status][0] ?? $participant->status" :label="$badgeStatus[$participant->status][1] ?? null" /></td>
                                        <td class="small text-muted">{{ optional($participant->checked_in_at)->translatedFormat('d M H:i') ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-person-plus" title="Belum ada peserta terdaftar" text="Centang anggota pada formulir absensi di bawah untuk mendaftarkannya." />
                @endif

                @permission('meetings.manage')
                    <form method="POST" action="{{ route('admin.meetings.attend', $meeting) }}" class="pt-3 border-top">
                        @csrf
                        <div class="small fw-semibold mb-2">Catat Kehadiran</div>
                        <div class="mb-2" style="max-width:220px">
                            <x-form.select name="status" label="Status untuk anggota yang dicentang"
                                :options="['attended' => 'Hadir', 'confirmed' => 'Konfirmasi hadir', 'invited' => 'Diundang', 'absent' => 'Tidak hadir']"
                                selected="attended" placeholder="false" col="mb-0" />
                        </div>
                        <div class="border rounded p-2 mb-2" style="max-height:240px;overflow:auto">
                            @foreach ($meeting->participants as $participant)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="hadir[]" value="{{ $participant->member_id }}"
                                        id="peserta{{ $participant->member_id }}"
                                        @checked(in_array($participant->status, ['attended', 'confirmed'], true))>
                                    <label class="form-check-label small" for="peserta{{ $participant->member_id }}">
                                        {{ $participant->member?->full_name ?? 'Anggota terhapus' }}
                                        <x-status-badge :status="$badgeStatus[$participant->status][0] ?? $participant->status" :label="$badgeStatus[$participant->status][1] ?? null" class="ms-1" />
                                    </label>
                                </div>
                            @endforeach

                            @foreach (array_diff(array_keys($members), $meeting->participants->pluck('member_id')->all()) as $id)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="hadir[]" value="{{ $id }}" id="calon{{ $id }}">
                                    <label class="form-check-label small text-muted" for="calon{{ $id }}">{{ $members[$id] }} <span style="font-size:.7rem">(belum terdaftar)</span></label>
                                </div>
                            @endforeach

                            @if (empty($members) && $meeting->participants->isEmpty())
                                <div class="small text-muted">Belum ada anggota aktif yang dapat dipilih.</div>
                            @endif
                        </div>
                        <div class="form-text small mb-2">Peserta lama yang tidak dicentang akan dicatat tidak hadir bila status yang dipilih adalah hadir/tidak hadir.</div>
                        <button class="btn btn-sm btn-primary"><i class="bi bi-clipboard-check me-1"></i>Simpan Absensi</button>
                    </form>
                @endpermission
            </x-admin.card>
        </div>
    </div>
@endsection
