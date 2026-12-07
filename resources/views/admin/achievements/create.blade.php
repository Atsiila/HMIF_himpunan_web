@extends('layouts.admin')

@section('title', 'Catat Prestasi')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Catat Prestasi" subtitle="Data ini menjadi isi halaman prestasi pada website publik."
        :back="route('admin.achievements.index')" />

    <form method="POST" action="{{ route('admin.achievements.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.achievements._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Prestasi</button>
            <a href="{{ route('admin.achievements.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
