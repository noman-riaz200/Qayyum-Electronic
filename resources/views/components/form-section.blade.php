@props(['title', 'hint' => null])

<section {{ $attributes->class(['form-section']) }}>
    <div class="form-section-head">
        <h2 class="form-section-title">{{ $title }}</h2>
        @if ($hint)
            <p class="form-section-hint">{{ $hint }}</p>
        @endif
    </div>
    {{ $slot }}
</section>
