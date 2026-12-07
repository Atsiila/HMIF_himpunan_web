@extends('layouts.admin')

@section('title', 'Transaksi ' . $transaction->code)
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header :title="'Transaksi ' . $transaction->code"
        :subtitle="$transaction->category?->name ?? 'Kategori terhapus'" :back="route('admin.finance.transactions')">
        @slot('actions')
            @permission('finance.manage')
                @if ($transaction->isEditable())
                    <a href="{{ route('admin.finance.transactions.edit', $transaction) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-pencil me-1"></i>Ubah
                    </a>
                    <button class="btn btn-sm btn-light text-danger"
                        data-delete-url="{{ route('admin.finance.transactions.destroy', $transaction) }}"
                        data-delete-name="transaksi {{ $transaction->code }}"><i class="bi bi-trash me-1"></i>Hapus</button>
                @endif
            @endpermission
            @permission('finance.view')
                <a href="{{ route('admin.finance.report') }}" class="btn btn-sm btn-light"><i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan</a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-4">
        <div class="col-lg-7">
            <x-admin.card title="Rincian transaksi" bodyClass="admin-card-body">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div>
                        <x-status-badge :status="$transaction->type" />
                        <div class="mt-2" style="font-size:1.6rem;font-weight:800">
                            <span class="{{ $transaction->type === 'income' ? 'text-success' : 'text-danger' }}">
                                {{ $transaction->type === 'income' ? '+' : '−' }}{{ rupiah((float) $transaction->amount) }}
                            </span>
                        </div>
                    </div>
                    <div class="text-end">
                        <x-status-badge :status="$transaction->status" />
                        <div class="small text-muted mt-1">{{ $transaction->transaction_date->format('d F Y') }}</div>
                    </div>
                </div>

                <div class="row small g-3">
                    <div class="col-6 col-md-3">
                        <div class="text-muted">Kategori</div>
                        <div class="fw-semibold">{{ $transaction->category?->name ?? '—' }} ({{ $transaction->category?->code ?? '—' }})</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted">Metode</div>
                        <div class="fw-semibold">{{ $transaction->payment_method_label }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted">Periode</div>
                        <div class="fw-semibold">{{ $transaction->period?->name ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted">Kode</div>
                        <div class="fw-semibold">{{ $transaction->code }}</div>
                    </div>
                    <div class="col-6 col-md-6">
                        <div class="text-muted">Program kerja</div>
                        <div class="fw-semibold">{{ $transaction->program?->name ?? 'Tidak terkait' }}</div>
                    </div>
                    <div class="col-6 col-md-6">
                        <div class="text-muted">Departemen</div>
                        <div class="fw-semibold">{{ $transaction->department?->name ?? 'Tidak terkait' }}</div>
                    </div>
                </div>

                <hr class="my-3">
                <div class="text-muted small mb-1">Uraian</div>
                <p class="mb-0">{{ $transaction->uraian ?: '—' }}</p>
            </x-admin.card>

            @if ($transaction->rejected_reason)
                <div class="alert alert-danger small mt-3">
                    <strong>Ditolak:</strong> {{ $transaction->rejected_reason }}
                </div>
            @endif

            <x-admin.card title="Bukti transaksi" bodyClass="admin-card-body">
                @if ($transaction->hasEvidence())
                    <p class="small text-muted">
                        Berkas disimpan di storage privat (tidak ada URL publik). Tautan di bawah tetap dijaga
                        permission <code>finance.view</code>.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-primary" target="_blank" rel="noopener"
                            href="{{ route('admin.finance.transactions.show', ['transaction' => $transaction, 'bukti' => 1]) }}">
                            <i class="bi bi-file-earmark-text me-1"></i>Lihat bukti
                        </a>
                        <a class="btn btn-sm btn-light"
                            href="{{ route('admin.finance.transactions.show', ['transaction' => $transaction, 'bukti' => 1, 'unduh' => 1]) }}">
                            <i class="bi bi-download me-1"></i>Unduh bukti
                        </a>
                    </div>
                    <div class="small text-muted mt-2">Path: {{ $transaction->evidence_path }}</div>
                @else
                    <x-admin.empty icon="bi-paperclip" title="Belum ada bukti" text="Ubah transaksi untuk mengunggah bukti." />
                @endif
            </x-admin.card>
        </div>

        <div class="col-lg-5">
            <div class="row g-3">
                <div class="col-12">
                    <x-admin.card title="Alur persetujuan" bodyClass="admin-card-body">
                        <ul class="list-unstyled small mb-0">
                            <li class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Diusulkan oleh</span>
                                <span>{{ $transaction->submitter?->name ?? '—' }}</span>
                            </li>
                            <li class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Tanggal dibuat</span>
                                <span>{{ $transaction->created_at?->format('d/m/Y H:i') }}</span>
                            </li>
                            <li class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Disetujui oleh</span>
                                <span>{{ $transaction->approver?->name ?? '—' }}</span>
                            </li>
                            <li class="d-flex justify-content-between py-1">
                                <span class="text-muted">Waktu persetujuan</span>
                                <span>{{ $transaction->approved_at?->format('d/m/Y H:i') ?? '—' }}</span>
                            </li>
                        </ul>
                    </x-admin.card>
                </div>

                @permission('finance.approve')
                    @if (in_array($transaction->status, ['pending', 'draft', 'rejected'], true))
                        <div class="col-12">
                            <x-admin.card title="Keputusan" bodyClass="admin-card-body">
                                <form action="{{ route('admin.finance.transactions.approve', $transaction) }}" method="POST" class="mb-3">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-check2-circle me-1"></i>Setujui transaksi
                                    </button>
                                </form>

                                <form action="{{ route('admin.finance.transactions.reject', $transaction) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <x-form.input name="rejected_reason" label="Alasan penolakan" required
                                        placeholder="Mis. bukti belum sesuai nominal" />
                                    <button class="btn btn-sm btn-outline-danger w-100">
                                        <i class="bi bi-x-circle me-1"></i>Tolak
                                    </button>
                                </form>
                            </x-admin.card>
                        </div>
                    @endif
                @endpermission

                <div class="col-12">
                    <x-admin.card title="Realisasi anggaran tertaut" bodyClass="p-0">
                        @if ($transaction->realizations->count())
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr><th>Pos anggaran</th><th class="text-end">Nilai</th><th>Tanggal</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transaction->realizations as $realization)
                                            <tr>
                                                <td class="small">{{ $realization->budget?->name ?? '—' }}</td>
                                                <td class="small text-end">{{ rupiah((float) $realization->amount) }}</td>
                                                <td class="small">{{ $realization->realized_at?->format('d/m/Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <x-admin.empty icon="bi-bar-chart" title="Tidak ditautkan ke anggaran"
                                text="Ubah transaksi dan pilih pos anggaran bila ini realisasi program." />
                        @endif
                    </x-admin.card>
                </div>
            </div>
        </div>
    </div>
@endsection
