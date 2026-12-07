@extends('layouts.admin')

@section('title', 'Iuran Anggota')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header title="Iuran Anggota"
        :subtitle="$period ? 'Tagihan periode ' . $period->name : 'Belum ada periode kepengurusan aktif'"
        :back="route('admin.finance.index')">
        @slot('actions')
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#generateModal">
                <i class="bi bi-magic me-1"></i>Generate tagihan
            </button>
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-admin.stat label="Total tagihan" :value="rupiah($tagihan)" icon="bi-receipt" tone="primary" />
        </div>
        <div class="col-6 col-md-3">
            <x-admin.stat label="Tertagih" :value="rupiah($tertagih)" icon="bi-cash-coin" tone="success" />
        </div>
        <div class="col-6 col-md-3">
            <x-admin.stat label="Belum lunas" :value="number_format($belumLunas).' tagihan'" icon="bi-exclamation-circle" tone="warning" />
        </div>
        <div class="col-6 col-md-3">
            <x-admin.stat label="Anggota aktif" :value="number_format($anggotaAktif)" icon="bi-people" tone="info" />
        </div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari anggota" :value="$filters['q'] ?? ''" placeholder="Nama atau NIM" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status bayar" col="mb-0" data-auto-submit
                    :options="['unpaid' => 'Belum bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas']"
                    :selected="$filters['status'] ?? ''" placeholder="Semua" />
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold" for="bulan">Bulan tagihan</label>
                <input type="month" id="bulan" name="bulan" value="{{ $filters['bulan'] ?? '' }}"
                    class="form-control form-control-sm" data-auto-submit>
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="angkatan" label="Angkatan" col="mb-0" data-auto-submit
                    :options="$angkatanOptions" :selected="$filters['angkatan'] ?? ''" placeholder="Semua" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.finance.dues') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$dues->total().' tagihan'" bodyClass="p-0">
        @if ($dues->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Anggota</th><th>Bulan</th><th class="text-end">Tagihan</th>
                            <th class="text-end">Dibayar</th><th class="text-end">Sisa</th>
                            <th>Status</th><th>Metode</th><th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dues as $due)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $due->member?->full_name ?? 'Anggota terhapus' }}</div>
                                    <div class="text-muted" style="font-size:.72rem">{{ $due->member?->nim }}</div>
                                </td>
                                <td class="small">{{ $due->due_for?->format('m/Y') }}</td>
                                <td class="small text-end">{{ rupiah((float) $due->amount) }}</td>
                                <td class="small text-end text-success">{{ rupiah((float) $due->paid_amount) }}</td>
                                <td class="small text-end text-danger">{{ rupiah($due->remaining) }}</td>
                                <td><x-status-badge :status="$due->status" /></td>
                                <td class="small">{{ $due->method ? ucfirst($due->method) : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($due->proof_path)
                                        <a href="{{ route('admin.finance.dues') }}#bukti-{{ $due->id }}"
                                            class="btn btn-sm btn-outline-secondary" title="Bukti pembayaran tersimpan privat">
                                            <i class="bi bi-paperclip"></i>
                                        </a>
                                    @endif
                                    @if ($due->status !== 'paid')
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#payModal"
                                            data-due-id="{{ $due->id }}"
                                            data-member="{{ $due->member?->full_name ?? 'Anggota' }}"
                                            data-remaining="{{ $due->remaining }}"
                                            data-url="{{ route('admin.finance.dues.pay', $due) }}">
                                            Catat bayar
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $dues->links() }}</div>
        @else
            <x-admin.empty icon="bi-cash-stack" title="Belum ada tagihan iuran"
                text="Gunakan tombol Generate tagihan untuk membuat iuran bulanan anggota aktif." />
        @endif
    </x-admin.card>

    {{-- Generate tagihan --}}
    <div class="modal fade" id="generateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.finance.dues.generate') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title h6">Generate tagihan iuran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Dibuat satu baris per anggota aktif untuk kombinasi (anggota, periode, bulan tagihan).
                        Menjalankan ulang bulan yang sama tidak menimbulkan duplikasi.
                    </p>
                    <x-form.input name="due_for" label="Bulan tagihan" type="month"
                        :value="now()->format('Y-m')" required hint="Format YYYY-MM." />
                    <x-form.input name="amount" label="Nominal per anggota (Rp)" type="number" min="0" step="500"
                        :value="$suggestedAmount" required />
                    <x-form.select name="angkatan" label="Batasi angkatan (opsional)" :options="$angkatanOptions" />
                    <x-form.switch name="only_active" label="Hanya anggota berstatus aktif" text="Hanya anggota aktif" :checked="true" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary btn-sm">Buat tagihan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Catat pembayaran (diisi oleh JS dari atribusi tombol) --}}
    <div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="payForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title h6">Catat pembayaran iuran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Anggota: <strong id="payMember">—</strong>
                        · sisa tagihan <strong id="payRemaining">—</strong></p>
                    <x-form.input name="amount" label="Nilai pembayaran (Rp)" type="number" min="1" step="1000" required
                        hint="Isi sebagian nominal untuk pembayaran bertahap." />
                    <x-form.select name="method" label="Metode" placeholder="false" required
                        :options="['cash' => 'Tunai', 'transfer' => 'Transfer', 'other' => 'Lainnya']" />
                    <x-form.input name="paid_at" label="Tanggal bayar" type="date" :value="now()->toDateString()" required />
                    <x-form.file name="proof" label="Bukti transfer (opsional)" accept=".pdf,.jpg,.jpeg,.png"
                        hint="Tersimpan privat, hanya dibuka lewat halaman keuangan." />
                    <x-form.input name="note" label="Catatan" placeholder="Mis. dibayar bertahap" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-success btn-sm">Simpan pembayaran</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const modal = document.getElementById('payModal');
            if (!modal) return;

            modal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger) return;

                document.getElementById('payForm').action = trigger.dataset.url;
                document.getElementById('payMember').textContent = trigger.dataset.member || '—';
                document.getElementById('payRemaining').textContent = new Intl.NumberFormat('id-ID', {
                    style: 'currency', currency: 'IDR', maximumFractionDigits: 0
                }).format(Number(trigger.dataset.remaining || 0));

                const amount = document.querySelector('#payForm input[name="amount"]');
                if (amount) amount.value = Number(trigger.dataset.remaining || 0);
            });
        })();
    </script>
@endpush
