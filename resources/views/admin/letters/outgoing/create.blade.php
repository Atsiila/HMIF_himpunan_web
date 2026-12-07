@extends('layouts.admin')

@section('title', 'Susun Surat Keluar')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header title="Susun Surat Keluar" subtitle="Nomor surat dibuat otomatis setelah draf disimpan" back="{{ route('admin.letters.outgoing') }}" />

    <form method="POST" action="{{ route('admin.letters.outgoing.store') }}" enctype="multipart/form-data" data-validate>
        @csrf
        <x-admin.card title="Draf Surat Keluar" bodyClass="p-3 p-lg-4">
            <div class="alert alert-info small py-2 mb-3" role="alert">
                <i class="bi bi-info-circle me-1"></i>
                Nomor surat mengikuti pola <code>HMIF/001/XX/KODE/TAHUN</code> dan urutan per kategori per tahun dijaga sistem agar tidak balapan.
            </div>

            @include('admin.letters.outgoing._form', [
                'letter' => null,
                'categories' => $categories,
                'programs' => $programs,
                'members' => $members,
            ])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Draf &amp; Minta Nomor</button>
                <a href="{{ route('admin.letters.outgoing') }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
