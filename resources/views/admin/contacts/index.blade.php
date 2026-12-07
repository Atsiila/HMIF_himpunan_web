@extends('layouts.admin')

@section('title', 'Pesan Masuk')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Pesan Masuk" subtitle="Inbox formulir kontak website publik. Aspirasi anggota berada di modul terpisah." />

    <div class="row g-3 mb-4">
        @foreach ($statuses as $key => $label)
            <div class="col-6 col-lg-3">
                <a href="{{ route('admin.contacts.index', ['status' => $key]) }}" class="text-decoration-none">
                    <x-admin.stat :label="$label" :value="$counts[$key] ?? 0" icon="bi-envelope-fill"
                        :tone="$key === 'new' ? 'warning' : ($key === 'replied' ? 'success' : 'primary')" />
                </a>
            </div>
        @endforeach
    </div>

    <x-admin.card title="Daftar Pesan" bodyClass="p-0">
        <form method="GET" action="{{ route('admin.contacts.index') }}" class="row g-2 p-3 pb-0 align-items-end">
            <div class="col-12 col-md-6">
                <x-form.input name="q" label="Cari" :value="request('q')" placeholder="Nama, email, atau subjek" col="" />
            </div>
            <div class="col-8 col-md-4">
                <x-form.select name="status" label="Status" :options="$statuses" :selected="request('status')" col="" />
            </div>
            <div class="col-4 col-md-2 d-grid mb-3">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-funnel"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-small text-secondary">
                        <th>Pengirim</th>
                        <th>Subjek</th>
                        <th>Kontak</th>
                        <th>Status</th>
                        <th>Diterima</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $message->name }}</div>
                                <div class="small text-secondary">{{ $message->email }}</div>
                            </td>
                            <td>
                                <a href="{{ route('admin.contacts.show', $message) }}" class="text-decoration-none">
                                    {{ $message->subject }}
                                </a>
                                <div class="small text-secondary">{{ Str::limit($message->message, 70) }}</div>
                            </td>
                            <td class="small">{{ $message->phone ?? '—' }}</td>
                            <td><x-status-badge :status="$message->status" /></td>
                            <td class="small">{{ $message->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.contacts.show', $message) }}" class="btn btn-outline-secondary" title="Buka &amp; balas">
                                        <i class="bi bi-reply"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger"
                                        data-delete-url="{{ route('admin.contacts.destroy', $message) }}"
                                        data-delete-name="pesan ini" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty icon="bi-inbox" title="Belum ada pesan"
                                    text="Pesan dari formulir kontak publik akan muncul di sini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-3 py-2">{{ $messages->links() }}</div>
    </x-admin.card>
@endsection
