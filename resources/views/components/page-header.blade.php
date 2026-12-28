@props([
    'title',
    'crumbs' => [],
])

<div class="page-header">
    <div>
        @if ($crumbs !== [])
            <nav class="breadcrumb-nav" aria-label="Page path">
                @foreach ($crumbs as $crumb)
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                        <span>/</span>
                    @else
                        <span>{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @isset($subtitle)
            <div class="page-subtitle">{{ $subtitle }}</div>
        @endisset
    </div>
    @isset($actions)
        <div class="page-actions">{{ $actions }}</div>
    @endisset
</div>
