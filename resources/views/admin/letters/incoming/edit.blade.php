@extends('layouts.admin')

@section('title', 'Ubah Surat Masuk')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header :title="'Ubah Surat Masuk — ' . $letter->letter_number" subtitle="Perbaiki data agenda surat masuk" back="{{ route('admin.letters.incoming.show', $letter) }}" />

    <form method="POST" action="{{ route('admin.letters.incoming.update', $letter) }}" enctype="multipart/form-data" data-validate>
        @csrf
        @method('PUT')
        <x-admin.card title="Data Surat Masuk" bodyClass="p-3 p-lg-4">
            @include('admin.letters.incoming._form', ['letter' => $letter, 'categories' => $categories])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.letters.incoming.show', $letter) }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
