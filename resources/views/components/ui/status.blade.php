@props(['value', 'label' => null])

@php
    $tone = match ($value) {
        'active', 'posted' => 'status-active',
        'submitted' => 'status-submitted',
        'cancelled', 'reversed' => 'status-cancelled',
        default => 'status-inactive',
    };
@endphp

<span {{ $attributes->class(['status-badge', $tone]) }}>{{ $label ?? ucfirst($value) }}</span>
