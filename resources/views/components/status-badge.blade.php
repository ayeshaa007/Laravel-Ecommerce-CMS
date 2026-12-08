@props(['status'])

@php
    $map = [
        'pending'    => 'warning',
        'processing' => 'info',
        'shipped'    => 'purple',
        'delivered'  => 'success',
        'cancelled'  => 'danger',
        'in stock'   => 'success',
        'out of stock' => 'danger',
        'low'        => 'warning',
    ];

    $tone = $map[strtolower($status)] ?? 'info';
@endphp

<span {{ $attributes->class(['badge', "badge--{$tone}"]) }}>{{ ucfirst($status) }}</span>
