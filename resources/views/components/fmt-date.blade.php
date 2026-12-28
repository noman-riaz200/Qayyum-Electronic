@props(['value' => null])

<span {{ $attributes->merge(['class' => 'num', 'dir' => 'ltr']) }}>{{ \App\Support\Format::date($value) }}</span>
