@extends('layouts.admin')

@section('title', 'Ubah Kegiatan')
@section('page_title', 'Kegiatan')

@section('content')
    <x-admin.header title="Ubah Kegiatan" :subtitle="$event->title" back="{{ route('admin.events.show', $event) }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data" data-validate>
            @csrf
            @method('PUT')
            @include('admin.events._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.events.show', $event) }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
