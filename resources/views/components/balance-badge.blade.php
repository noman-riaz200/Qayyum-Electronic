@props(['amount'])

@php
    $amount = (int) $amount;
@endphp

@if ($amount > 0)
    <span class="status-badge badge-danger">{{ \App\Support\Format::money($amount) }}</span>
@else
    <span class="status-badge badge-success">No balance</span>
@endif
