{{-- Small "x" inside a filter field (inside filtrosAoVivo): clears only that field. Hidden while the field is empty. --}}
@props(['campo', 'rotulo', 'direita' => 'right-0'])

<button type="button" x-cloak x-show="valores.{{ $campo }}" x-on:click="limpar('{{ $campo }}')"
    {{ $attributes->class(['absolute inset-y-0 flex items-center px-3 text-gray-400 hover:text-gray-700 focus:outline-none focus-visible:text-indigo-600', $direita]) }}>
    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
    </svg>
    <span class="sr-only">Limpar {{ $rotulo }}</span>
</button>
