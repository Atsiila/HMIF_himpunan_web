@props(['title' => null, 'bodyClass' => 'admin-card-body', 'actions' => null])

<div {{ $attributes->merge(['class' => 'admin-card mb-4']) }}>
    @if ($title || $actions)
        <div class="admin-card-header">
            <span>{{ $title }}</span>
            @if ($actions)
                <span class="fw-normal small">{{ $actions }}</span>
            @endif
        </div>
    @endif
    <div class="{{ $bodyClass }}">{{ $slot }}</div>
</div>
