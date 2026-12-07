@extends('layouts.member')

@section('title', 'Iuran Anggota')
@section('page_title', 'Iuran & Kewajiban Keuangan')

@section('content')
    <x-admin.header title="Iuran Anggota"
        :subtitle="'Rincian iuran untuk ' . $member->full_name . ($member->nim ? ' (NIM ' . $member->nim . ')' : '')" />

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Tagihan" :value="rupiah($total)" icon="bi-receipt" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Sudah Dibayar" :value="rupiah($paid)" icon="bi-check2-circle" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Sisa Tagihan" :value="rupiah($outstanding)" icon="bi-exclamation-circle" tone="danger" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Belum Lunas" :value="$openCount" icon="bi-hourglass-split" tone="warning" /></div>
    </div>

    <x-admin.card title="Riwayat Iuran" bodyClass="admin-card-body p-0">
        @if ($dues->isEmpty())
            <div class="p-4">
                <x-admin.empty icon="bi-wallet2" title="Belum ada tagihan iuran"
                    text="Tagihan iuran Anda dibuat oleh Bendahara per periode kepengurusan dan akan tampil di sini." />
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Periode Tagihan</th>
                            <th>Periode Kepengurusan</th>
                            <th class="text-end">Tagihan</th>
                            <th class="text-end">Dibayar</th>
                            <th class="text-end">Sisa</th>
                            <th>Status</th>
                            <th>Cara Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dues as $due)
                            @php $remaining = (float) $due->amount - (float) $due->paid_amount; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $due->due_for->format('F Y') }}</td>
                                <td class="small">{{ $periodNames[$due->management_period_id] ?? 'Periode #' . $due->management_period_id }}</td>
                                <td class="text-end">{{ rupiah($due->amount) }}</td>
                                <td class="text-end">{{ rupiah($due->paid_amount) }}</td>
                                <td class="text-end {{ $remaining > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}">
                                    {{ rupiah(max(0, $remaining)) }}
                                </td>
                                <td>
                                    <x-status-badge :status="$due->status" />
                                    @if ($due->paid_at)
                                        <div class="small text-secondary mt-1">
                                            <i class="bi bi-calendar-check me-1"></i>{{ $due->paid_at->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="small">
                                    @if ($due->method)
                                        {{ match ($due->method) { 'cash' => 'Tunai', 'transfer' => 'Transfer', default => 'Lainnya' } }}
                                    @else
                                        <span class="text-secondary">{{ $due->paid_amount > 0 ? 'Belum tercatat' : '—' }}</span>
                                    @endif
                                    @if ($due->proof_path)
                                        <span class="badge badge-soft-info ms-1"><i class="bi bi-paperclip me-1"></i>bukti terunggah</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-group-divider">
                        <tr class="fw-semibold">
                            <td colspan="2">Total {{ $dues->count() }} tagihan</td>
                            <td class="text-end">{{ rupiah($total) }}</td>
                            <td class="text-end">{{ rupiah($paid) }}</td>
                            <td class="text-end">{{ rupiah($outstanding) }}</td>
                            <td colspan="2" class="small text-secondary">
                                {{ $openCount === 0 ? 'Semua iuran sudah lunas. Terima kasih.' : 'Konfirmasi pembayaran ke Bendahara.' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-admin.card>

    <div class="alert alert-light border small mb-0">
        <i class="bi bi-info-circle me-1"></i>
        Status pelunasan dihitung dari jumlah yang sudah dibayar oleh Bendahara. Data iuran anggota lain tidak ditampilkan
        di area anggota — hubungi Bendahara bila angka di atas tampak berbeda dari catatan Anda.
    </div>
@endsection
