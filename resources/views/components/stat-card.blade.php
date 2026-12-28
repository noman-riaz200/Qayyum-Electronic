@props([
    'label',
    'value',
    'icon' => 'dashboard',
    'tone' => 'navy',
    'href' => null,
    'hint' => null,
])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['stat-card', 'stat-'.$tone, 'text-decoration-none']) }}>
    <div class="stat-icon"><x-icon :name="$icon" :size="22" /></div>
    <div class="stat-body">
        <div class="stat-label">{{ $label }}</div>
        <div class="stat-value">{{ $value }}</div>
        @if ($hint)
            <div class="stat-hint">
                @if (is_string($hint) && preg_match('/^\d{2}-\d{2}-\d{4}$/', $hint) === 1)
                    <span class="num" dir="ltr">{{ $hint }}</span>
                @else
                    {{ $hint }}
                @endif
            </div>
        @endif
    </div>
</{{ $tag }}>
