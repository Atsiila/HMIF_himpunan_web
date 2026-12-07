@extends('layouts.admin')

@section('title', 'Tambah Kegiatan')
@section('page_title', 'Kegiatan')

@section('content')
    <x-admin.header title="Tambah Kegiatan" back="{{ route('admin.events.index') }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" data-validate>
            @csrf
            @include('admin.events._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
