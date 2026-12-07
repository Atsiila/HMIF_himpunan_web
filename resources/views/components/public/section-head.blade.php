@props(['eyebrow' => null, 'title', 'text' => null, 'center' => false])

<div {{ $attributes->merge(['class' => 'mb-5 gs_reveal ' . ($center ? 'text-center mx-auto' : '')]) }} style="{{ $center ? 'max-width: 720px;' : '' }}">
    @if ($eyebrow)
        <span class="section-eyebrow mb-3 d-inline-flex"><span class="d-inline-block" style="width:26px;height:2px;background:currentColor"></span>{{ $eyebrow }}</span>
    @endif
    <h2 class="section-title fs-1 mb-3 gs_text_reveal">{!! $title !!}</h2>
    @if ($text)<p class="text-secondary mb-0 lead">{{ $text }}</p>@endif
</div>
