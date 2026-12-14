{{-- White panel with an optional title (h2) and actions next to it. --}}
@props(['titulo' => null, 'semMargem' => false])

<section {{ $attributes->merge(['class' => 'bg-white shadow-sm sm:rounded-lg']) }}>
    @if ($titulo)
        <div class="px-4 sm:px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-gray-900">{{ $titulo }}</h2>
            {{ $acoes ?? '' }}
        </div>
    @endif

    <div @class(['p-4 sm:p-6' => ! $semMargem])>
        {{ $slot }}
    </div>
</section>
