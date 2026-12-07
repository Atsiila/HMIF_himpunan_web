@extends('layouts.admin')

@section('title', 'Pesan: '.$message->subject)
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header :title="$message->subject" subtitle="Pesan masuk dari formulir kontak website publik."
        :back="route('admin.contacts.index')">
        @slot('actions')
            <button type="button" class="btn btn-outline-danger btn-sm"
                data-delete-url="{{ route('admin.contacts.destroy', $message) }}" data-delete-name="pesan ini">
                <i class="bi bi-trash me-1"></i>Hapus Pesan
            </button>
        @endslot
    </x-admin.header>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Isi Pesan">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <div class="fw-bold">{{ $message->name }}</div>
                        <div class="small text-secondary">{{ $message->email }}@if($message->phone) · {{ $message->phone }} @endif</div>
                    </div>
                    <div class="text-end">
                        <x-status-badge :status="$message->status" />
                        <div class="small text-secondary mt-1">{{ $message->created_at->format('d F Y H:i') }}</div>
                    </div>
                </div>

                <p class="mb-0" style="white-space: pre-line;">{{ $message->message }}</p>

                <hr>
                <div class="small text-secondary">
                    Diterima dari IP {{ $message->ip_address ?? '—' }} · terakhir diperbarui
                    {{ $message->updated_at->format('d/m/Y H:i') }}
                </div>
            </x-admin.card>

            <x-admin.card title="Balasan Admin">
                <form method="POST" action="{{ route('admin.contacts.reply', $message) }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <x-form.textarea name="reply_body" label="Isi Balasan" rows="6" required
                        :value="$message->reply_body"
                        hint="Balasan disimpan sebagai arsip internal dan menandai pesan sebagai sudah dibalas. Kirim manual ke email pengirim bila diperlukan." />

                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-md-6">
                            <x-form.select name="status" label="Status setelah dibalas"
                                :options="['replied' => 'Dibalas', 'archived' => 'Langsung diarsipkan']"
                                :selected="$message->status === 'archived' ? 'archived' : 'replied'" placeholder="false" col="mb-0" />
                        </div>
                        <div class="col-12 col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Simpan Balasan</button>
                            <a href="{{ route('admin.contacts.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
                        </div>
                    </div>
                </form>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            <x-admin.card title="Riwayat Penanganan">
                <ul class="list-unstyled small mb-0">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Status</span><span><x-status-badge :status="$message->status" /></span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Dibalas oleh</span><span class="fw-semibold">{{ $message->replier?->name ?? '—' }}</span>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-secondary">Waktu balasan</span>
                        <span class="fw-semibold">{{ $message->replied_at?->format('d/m/Y H:i') ?? 'belum dibalas' }}</span>
                    </li>
                </ul>

                @if ($message->reply_body)
                    <div class="alert alert-light border mt-3 mb-0">
                        <div class="small fw-semibold mb-1"><i class="bi bi-reply-fill me-1"></i>Balasan tersimpan</div>
                        <div class="small" style="white-space: pre-line;">{{ $message->reply_body }}</div>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Balas Cepat">
                <a href="mailto:{{ $message->email }}?subject=Re:%20{{ rawurlencode($message->subject) }}"
                    class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-envelope me-1"></i>Buka {{ $message->email }} di aplikasi email
                </a>
                <p class="small text-secondary mt-2 mb-0">
                    Sistem ini tidak mengirim email; balasan hanya diarsipkan di sini.
                </p>
            </x-admin.card>
        </div>
    </div>
@endsection
