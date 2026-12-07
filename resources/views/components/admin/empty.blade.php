@props(['icon' => 'bi-inbox', 'title' => 'Belum ada data', 'text' => null])

<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <h3 class="h6 mt-2 mb-1">{{ $title }}</h3>
    @if ($text)<p class="small mb-0">{{ $text }}</p>@endif
    @if ($slot->isEmpty() === false)
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
