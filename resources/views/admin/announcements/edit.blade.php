@extends('layouts.admin')

@section('title', 'Ubah Pengumuman')
@section('page_title', 'Pengumuman Internal')

@section('content')
    <x-admin.header title="Ubah Pengumuman" :subtitle="$announcement->title" :back="route('admin.announcements.show', $announcement)" />

    <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.announcements._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            <a href="{{ route('admin.announcements.show', $announcement) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </form>
@endsection
