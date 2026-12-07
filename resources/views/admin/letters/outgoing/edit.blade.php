@extends('layouts.admin')

@section('title', 'Ubah Surat Keluar')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header :title="'Ubah Surat Keluar — ' . $letter->letter_number" subtitle="Perbaiki isi draf surat" back="{{ route('admin.letters.outgoing.show', $letter) }}" />

    <form method="POST" action="{{ route('admin.letters.outgoing.update', $letter) }}" enctype="multipart/form-data" data-validate>
        @csrf
        @method('PUT')
        <x-admin.card title="Data Surat Keluar" bodyClass="p-3 p-lg-4">
            @if ($letter->status === 'draft')
                <div class="alert alert-warning small py-2 mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Mengganti kategori atau tanggal surat pada draf akan meminta ulang nomor otomatis dari sistem.
                </div>
            @else
                <div class="alert alert-secondary small py-2 mb-3" role="alert">
                    <i class="bi bi-lock me-1"></i>
                    Status surat <strong>{{ $letter->status }}</strong> — nomor surat <code>{{ $letter->letter_number }}</code> sudah terkunci dan tidak dapat berubah.
                </div>
            @endif

            @include('admin.letters.outgoing._form', [
                'letter' => $letter,
                'categories' => $categories,
                'programs' => $programs,
                'members' => $members,
            ])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.letters.outgoing.show', $letter) }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
