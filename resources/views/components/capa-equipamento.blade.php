{{-- Cover photo of an equipment (the first of its images), or a camera icon when it has none. Load 'imagens' first. --}}
@props(['equipamento'])

@php($capa = $equipamento->capa())

<div {{ $attributes->merge(['class' => 'overflow-hidden bg-gray-100']) }}>
    @if ($capa)
        <img src="{{ $capa->url() }}" alt="{{ $equipamento->brand }} {{ $equipamento->model }}" loading="lazy" class="h-full w-full object-cover">
    @else
        <div class="flex h-full w-full items-center justify-center text-gray-300" role="img" aria-label="Sem imagem">
            <svg class="h-1/3 max-h-12 w-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
        </div>
    @endif
</div>
