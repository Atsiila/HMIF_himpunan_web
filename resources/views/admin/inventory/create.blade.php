@extends('layouts.admin')

@section('title', 'Tambah Barang Inventaris')
@section('page_title', 'Inventaris')

@section('content')
    <x-admin.header title="Tambah Barang Inventaris" subtitle="Catat kepemilikan organisasi beserta stok dan lokasinya" back="{{ route('admin.inventory.items') }}" />

    <form method="POST" action="{{ route('admin.inventory.items.store') }}" enctype="multipart/form-data" data-validate>
        @csrf
        <x-admin.card title="Data Barang" bodyClass="p-3 p-lg-4">
            @include('admin.inventory._form', ['item' => null])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Barang</button>
                <a href="{{ route('admin.inventory.items') }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
