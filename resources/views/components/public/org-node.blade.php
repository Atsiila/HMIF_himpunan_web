@props(['node', 'top' => false, 'showPhoto' => true])

{{-- $node = ['position' => Position, 'holder' => Member|null] --}}
<div data-tilt {{ $attributes->merge(['class' => 'org-node ' . ($top ? 'org-top' : '')]) }}>
    <div class="org-role">{{ $node['position']->name }}</div>
    @if ($node['holder'])
        @if ($showPhoto)
            <img src="{{ $node['holder']->photo_url }}" alt="Foto {{ $node['holder']->full_name }}"
                 class="rounded-circle mb-2" width="58" height="58" style="object-fit:cover;border:2px solid rgba(47,129,253,.25)" loading="lazy">
        @endif
        <div class="org-name">{{ $node['holder']->full_name }}</div>
        <div class="small text-secondary">{{ $node['holder']->nim }}</div>
    @else
        <div class="org-name text-secondary">Belum terisi</div>
        <div class="small text-secondary">Menunggu pengisian</div>
    @endif
    @if ($node['position']->department && ! $top)
        <div class="small text-secondary mt-1">{{ $node['position']->department->name }}</div>
    @endif
</div>
