@extends('layouts.admin')

@section('title', $task->title)
@section('page_title', 'Tugas (Kanban)')

@section('content')
    <x-admin.header :title="$task->title" back="{{ route('admin.tasks.index') }}">
        @slot('actions')
            @permission('tasks.manage')
                <a href="{{ route('admin.tasks.edit', $task) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.tasks.destroy', $task) }}" data-delete-name="{{ $task->title }}"><i class="bi bi-trash me-1"></i>Hapus</button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Detail Tugas" bodyClass="p-3 p-lg-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$task->column" :label="$columns[$task->column][0]" />
                    <x-status-badge :status="$task->priority" :label="$priorities[$task->priority]" />
                    @if ($task->due_date)
                        <span class="badge badge-soft-{{ $task->due_date->isPast() && $task->column !== 'done' ? 'danger' : 'info' }}">
                            <i class="bi bi-calendar-event me-1"></i>Jatuh tempo {{ $task->due_date->translatedFormat('d M Y') }}
                        </span>
                    @endif
                </div>

                @if ($task->description)
                    <p>{!! nl2br(e($task->description)) !!}</p>
                @else
                    <p class="text-muted small">Tidak ada deskripsi.</p>
                @endif

                <dl class="row small mb-0 mt-3">
                    <dt class="col-sm-3">Program</dt><dd class="col-sm-9">{{ $task->program?->name ?? '—' }}</dd>
                    <dt class="col-sm-3">Departemen</dt><dd class="col-sm-9">{{ $task->department?->name ?? '—' }}</dd>
                    <dt class="col-sm-3">Penanggung Jawab</dt>
                    <dd class="col-sm-9">
                        @if ($task->assignee)
                            <span class="avatar-circle d-inline-flex align-items-center" style="width:26px;height:26px;font-size:.65rem;">{{ Str::of($task->assignee->full_name)->substr(0, 2)->upper() }}</span>
                            {{ $task->assignee->full_name }}
                        @else — @endif
                    </dd>
                    <dt class="col-sm-3">Dibuat oleh</dt><dd class="col-sm-9">{{ $task->creator?->name ?? '—' }}</dd>
                    <dt class="col-sm-3">Dibuat</dt><dd class="col-sm-9">{{ $task->created_at->translatedFormat('d M Y H:i') }}</dd>
                    @if ($task->completed_at)
                        <dt class="col-sm-3">Selesai</dt><dd class="col-sm-9">{{ $task->completed_at->translatedFormat('d M Y H:i') }}</dd>
                    @endif
                </dl>
            </x-admin.card>

            {{-- Lampiran --}}
            <x-admin.card title="Lampiran" :actions="$task->attachments->count() . ' berkas'">
                @permission('tasks.manage')
                    <form method="POST" action="{{ route('admin.tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-12 col-md-4"><x-form.input name="name" label="Nama" placeholder="Opsional" col="mb-0" /></div>
                        <div class="col-12 col-md-5"><x-form.file name="file" label="Berkas" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required col="mb-0" /></div>
                        <div class="col-12 col-md-3"><button class="btn btn-primary btn-sm w-100"><i class="bi bi-upload me-1"></i>Unggah</button></div>
                    </form>
                @endpermission
                @forelse ($task->attachments as $attachment)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <span class="small"><i class="bi bi-paperclip me-1"></i><a href="{{ route('admin.tasks.attachments.download', $attachment) }}">{{ $attachment->name }}</a>
                            <span class="text-muted">({{ number_format($attachment->size / 1024, 1) }} KB)</span></span>
                        <span class="d-flex gap-1">
                            <a class="btn btn-sm btn-light" href="{{ route('admin.tasks.attachments.download', $attachment) }}"><i class="bi bi-download"></i></a>
                            @permission('tasks.manage')
                                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.tasks.attachments.destroy', $attachment) }}" data-delete-name="lampiran"><i class="bi bi-trash"></i></button>
                            @endpermission
                        </span>
                    </div>
                @empty
                    <x-admin.empty icon="bi-paperclip" title="Belum ada lampiran" />
                @endforelse
            </x-admin.card>

            {{-- Komentar --}}
            <x-admin.card title="Diskusi / Komentar">
                @forelse ($task->comments as $comment)
                    <div class="d-flex gap-2 mb-3">
                        <span class="avatar-circle" style="width:32px;height:32px;font-size:.72rem;">{{ $comment->user?->initials ?? '?' }}</span>
                        <div class="flex-grow-1">
                            <div class="bg-light rounded p-2">
                                <div class="d-flex justify-content-between">
                                    <strong class="small">{{ $comment->user?->name ?? 'Anggota' }}</strong>
                                    <span class="text-muted" style="font-size:.7rem">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="small">{!! nl2br(e($comment->body)) !!}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-chat-dots" title="Belum ada komentar" />
                @endforelse

                <form method="POST" action="{{ route('admin.tasks.comments.store', $task) }}" data-validate>
                    @csrf
                    <x-form.textarea name="body" label="Tulis komentar" rows="2" required placeholder="Tanggapan untuk tugas ini…" col="mb-2" />
                    <button class="btn btn-sm btn-primary"><i class="bi bi-send me-1"></i>Kirim</button>
                </form>
            </x-admin.card>
        </div>

        {{-- Riwayat status --}}
        <div class="col-12 col-lg-4">
            <x-admin.card title="Riwayat Status">
                @forelse ($task->logs as $log)
                    <div class="d-flex gap-2 py-2 border-bottom">
                        <i class="bi bi-arrow-repeat text-primary"></i>
                        <div class="small">
                            <div>
                                {{ $log->from_column ? ($columns[$log->from_column][0] ?? $log->from_column) : '—' }}
                                <i class="bi bi-arrow-right mx-1"></i>
                                <strong>{{ $columns[$log->to_column][0] ?? $log->to_column }}</strong>
                            </div>
                            <div class="text-muted" style="font-size:.72rem">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->translatedFormat('d M Y H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-clock-history" title="Belum ada riwayat" text="Riwayat muncul saat tugas dipindahkan antar kolom." />
                @endforelse
            </x-admin.card>
        </div>
    </div>
@endsection
