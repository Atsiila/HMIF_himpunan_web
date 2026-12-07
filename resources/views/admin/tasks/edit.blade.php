@extends('layouts.admin')

@section('title', 'Ubah Tugas')
@section('page_title', 'Tugas (Kanban)')

@section('content')
    <x-admin.header title="Ubah Tugas" :subtitle="$task->title" back="{{ route('admin.tasks.show', $task) }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.tasks.update', $task) }}" data-validate>
            @csrf
            @method('PUT')
            @include('admin.tasks._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.tasks.show', $task) }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
