@extends('layouts.member')

@section('title', 'Aspirasi & Kritik')
@section('page_title', 'Aspirasi, Kritik & Saran')

@section('content')
    <x-admin.header title="Aspirasi & Kritik"
        subtitle="Sampaikan masukan untuk organisasi. Halaman ini hanya menampilkan aspirasi milik Anda sendiri." />

    <div class="row g-3 mb-4">
        <div class="col-4"><x-admin.stat label="Total Terkirim" :value="$stats['total']" icon="bi-chat-square-text" tone="navy" /></div>
        <div class="col-4"><x-admin.stat label="Masih Diproses" :value="$stats['open']" icon="bi-hourglass-split" tone="warning" /></div>
        <div class="col-4"><x-admin.stat label="Sudah Ditanggapi" :value="$stats['responded']" icon="bi-check2-circle" tone="success" /></div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <x-admin.card title="Kirim Aspirasi Baru">
                <form method="POST" action="{{ route('member.aspirations.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <x-form.select name="category" label="Kategori" :options="$categories" required placeholder="— Pilih kategori —" col="mb-0" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <x-form.select name="department_id" label="Departemen Terkait" :options="$departments" placeholder="— Umum / seluruh HMIF —" col="mb-0" />
                        </div>
                        <div class="col-12">
                            <x-form.input name="title" label="Judul" required placeholder="Ringkas, mis. Usulan jadwal kerja panitia" col="mb-0" />
                        </div>
                        <div class="col-12">
                            <x-form.textarea name="content" label="Isi" :rows="5" required
                                placeholder="Jelaskan kondisi yang Anda alami dan usulan perbaikannya." col="mb-0"
                                hint="Tidak ada format khusus — tulisan polos akan dikirim apa adanya." />
                        </div>
                        <div class="col-12">
                            <x-form.switch name="is_anonymous" text="Kirim tanpa nama"
                                label="Jika dicentang, kolom nama dan email tidak disimpan sama sekali." />
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>Kirim Aspirasi
                            </button>
                        </div>
                    </div>
                </form>
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-7">
            <x-admin.card title="Aspirasi Saya">
                @if ($aspirations->isEmpty())
                    <x-admin.empty icon="bi-chat-quote" title="Belum ada aspirasi"
                        text="Masukan pertama Anda akan muncul di daftar ini beserta tanggapan pengurus." />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Tanggapan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($aspirations as $aspiration)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $aspiration->title }}</div>
                                            <div class="small text-secondary">
                                                {{ $aspiration->created_at->format('d/m/Y H:i') }}
                                                @if ($aspiration->is_anonymous)
                                                    <span class="badge badge-soft-secondary ms-1">Tanpa nama</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td><span class="badge badge-soft-info">{{ Str::ucfirst($aspiration->category) }}</span></td>
                                        <td><x-status-badge :status="$aspiration->status" /></td>
                                        <td class="small">
                                            {{ $aspiration->responses->count() }} tanggapan
                                            @if ($aspiration->department)
                                                <div class="text-secondary">{{ $aspiration->department->name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('member.aspirations.show', $aspiration) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1"></i>Lihat
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">{{ $aspirations->links() }}</div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
