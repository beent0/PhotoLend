{{-- Date and time as dd/mm/aaaa hh:mm (app timezone), or a placeholder when empty. Kept on one line so no space is added after it. --}}
@props(['valor', 'vazio' => '—'])
@if ($valor)<time datetime="{{ $valor->toIso8601String() }}" {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>{{ $valor->format('d/m/Y H:i') }}</time>@else<span {{ $attributes }}>{{ $vazio }}</span>@endif
