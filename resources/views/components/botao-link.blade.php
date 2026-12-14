{{-- A link that looks like a button. --}}
@props(['estilo' => 'primario', 'pequeno' => false])

<a {{ $attributes->class([
    'inline-flex items-center justify-center gap-1 rounded-md border font-semibold uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150',
    'px-4 py-2 text-xs' => ! $pequeno,
    'px-3 py-1.5 text-[0.7rem]' => $pequeno,
    'bg-gray-800 border-transparent text-white hover:bg-gray-700' => $estilo === 'primario',
    'bg-white border-gray-300 text-gray-700 shadow-sm hover:bg-gray-50' => $estilo === 'secundario',
]) }}>{{ $slot }}</a>
