@extends('layouts.admin')

@section('title', 'Catat Surat Masuk')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header title="Catat Surat Masuk" subtitle="Agenda surat masuk organisasi" back="{{ route('admin.letters.incoming') }}" />

    <form method="POST" action="{{ route('admin.letters.incoming.store') }}" enctype="multipart/form-data" data-validate>
        @csrf
        <x-admin.card title="Data Surat Masuk" bodyClass="p-3 p-lg-4">
            @include('admin.letters.incoming._form', ['letter' => null, 'categories' => $categories])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Surat Masuk</button>
                <a href="{{ route('admin.letters.incoming') }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
