@props(['status'])

@php
    $map = [
        'active' => ['Active', 'badge-info'],
        'completed' => ['Completed', 'badge-success'],
        'defaulted' => ['Defaulted', 'badge-danger'],
        'returned' => ['Returned', 'badge-warning'],
        'paid' => ['Paid', 'badge-success'],
        'partial' => ['Partial', 'badge-warning'],
        'pending' => ['Pending', 'badge-muted'],
        'overdue' => ['Overdue', 'badge-danger'],
        'advance' => ['Advance', 'badge-info'],
        'installment' => ['Installment', 'badge-info'],
        'penalty' => ['Penalty', 'badge-warning'],
        'reversal' => ['Reversal', 'badge-muted'],
        'other' => ['Other', 'badge-muted'],
    ];
    [$label, $class] = $map[$status] ?? [$status, 'badge-muted'];
@endphp

<span {{ $attributes->class(['status-badge', $class]) }}>{{ $label }}</span>
