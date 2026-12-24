@props(['value'])

@php
    $tone = match ($value) {
        'active', 'posted' => 'status-active',
        'submitted' => 'status-submitted',
        'cancelled', 'reversed' => 'status-cancelled',
        default => 'status-inactive',
    };
@endphp

<span {{ $attributes->class(['status-badge', $tone]) }}>{{ ucfirst($value) }}</span>
