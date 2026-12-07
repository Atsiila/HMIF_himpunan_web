@extends('layouts.admin')

@section('title', 'Ubah Transaksi')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header :title="'Ubah Transaksi ' . $transaction->code"
        subtitle="Transaksi yang sudah disetujui terkunci dan tidak dapat diubah"
        :back="route('admin.finance.transactions.show', $transaction)" />

    @include('admin.finance._transaction-form', [
        'action' => route('admin.finance.transactions.update', $transaction),
        'method' => 'PUT',
    ])
@endsection
