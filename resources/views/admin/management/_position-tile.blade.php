@php
    $holders = $byPosition[$position->getKey()] ?? collect();
    $history = $historyByPosition[$position->getKey()] ?? collect();
    $compact ??= false;
@endphp

<div class="col-12 {{ $compact ? '' : 'col-md-6 col-xl-3' }}">
    <div class="border rounded h-100 p-3 d-flex flex-column gap-2">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="lh-sm">
                <div class="small fw-semibold">{{ $position->name }}</div>
                <div class="text-secondary" style="font-size:.72rem">
                    {{ $tiers[$position->tier] ?? $position->tier }}
                    @if ($position->division?->name)
                        · {{ $position->division->name }}
                    @endif
                </div>
            </div>
            @permission('management.manage')
                <button type="button" class="btn btn-sm btn-light border py-0 px-1" title="Tugaskan pengurus"
                        data-assign-open="{{ $position->getKey() }}">
                    <i class="bi bi-person-add"></i>
                </button>
            @endpermission
        </div>

        @forelse ($holders as $assignment)
            <div class="d-flex align-items-center gap-2">
                <img src="{{ $assignment->member?->photo_url ?? asset('images/member-placeholder.svg') }}"
                     alt="" width="34" height="34" class="rounded-circle border" loading="lazy">
                <div class="flex-grow-1 lh-sm">
                    @if ($assignment->member)
                        <a href="{{ route('admin.members.show', $assignment->member) }}"
                           class="small fw-semibold text-decoration-none">{{ $assignment->member->full_name }}</a>
                        <div class="text-secondary" style="font-size:.72rem">{{ $assignment->member->nim }}</div>
                    @else
                        <span class="small text-secondary">Anggota tidak ditemukan</span>
                    @endif
                    <div class="text-secondary" style="font-size:.72rem">
                        {{ $assignment->started_at?->translatedFormat('d M Y') ?? '—' }}
                        s/d {{ $assignment->ended_at?->translatedFormat('d M Y') ?? 'berakhir' }}
                    </div>
                </div>
                @permission('management.manage')
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 py-0 px-1" title="Lepas jabatan"
                            data-delete-url="{{ route('admin.management.unassign', $assignment) }}"
                            data-delete-name="penugasan {{ $assignment->member?->full_name ?: 'ini' }}">
                        <i class="bi bi-x-lg"></i>
                    </button>
                @endpermission
            </div>
        @empty
            <div class="small text-secondary">Belum terisi</div>
        @endforelse

        @if ($history->isNotEmpty())
            <div class="mt-auto">
                <button class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="collapse"
                        data-bs-target="#history-{{ $position->getKey() }}" aria-expanded="false">
                    <i class="bi bi-clock-history"></i> Riwayat {{ $history->count() }} pemegang
                </button>
                <div class="collapse" id="history-{{ $position->getKey() }}">
                    <ul class="list-unstyled small text-secondary mb-0 mt-1">
                        @foreach ($history as $old)
                            <li>
                                {{ $old->member?->full_name ?? 'Anggota dihapus' }}
                                · {{ $old->started_at?->translatedFormat('d M Y') ?? '?' }}
                                – {{ $old->ended_at?->translatedFormat('d M Y') ?? '?' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @permission('management.manage')
            <div class="d-flex gap-1 {{ $compact ? '' : 'mt-auto' }}">
                <a href="{{ route('admin.management.positions.edit', $position) }}" class="btn btn-sm btn-light py-0 px-2" title="Ubah jabatan">
                    <i class="bi bi-pencil"></i>
                </a>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus jabatan"
                        data-delete-url="{{ route('admin.management.positions.destroy', $position) }}"
                        data-delete-name="jabatan {{ $position->name }}">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        @endpermission
    </div>
</div>
