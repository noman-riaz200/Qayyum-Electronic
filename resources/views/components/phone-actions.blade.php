@props(['phone'])

@php
    $tel = \App\Support\Phone::tel($phone);
@endphp

<span class="phone-actions">
    <span class="num" dir="ltr">{{ $phone }}</span>
    <button type="button" class="btn btn-sm btn-outline-secondary copy-phone" data-phone="{{ $phone }}">Copy</button>
    @if ($tel)
        <a href="{{ $tel }}" class="btn btn-sm btn-outline-success">Call</a>
    @endif
</span>
