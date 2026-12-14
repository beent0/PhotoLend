{{-- Coloured badge with the Portuguese label of a state value (App\View\Estado). --}}
@props(['tipo', 'valor'])

@php
    $cores = match (\App\View\Estado::cor($tipo, $valor)) {
        'green' => 'bg-green-100 text-green-800',
        'blue' => 'bg-blue-100 text-blue-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'red' => 'bg-red-100 text-red-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap '.$cores]) }}>{{ \App\View\Estado::label($tipo, $valor) }}</span>
