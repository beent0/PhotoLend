{{--
    A one-button form for actions on a row (approve, cancel, delete...).
    'confirmar' asks first, in our own dialog (x-confirmacao). The confirm button says
    'confirmarBotao' or, by default, the text of this button.
--}}
@props(['action', 'method' => 'POST', 'confirmar' => null, 'confirmarBotao' => null, 'estilo' => 'primario'])

@php
    // Text of the button without the screen-reader part ("Apagar<span class="sr-only"> Canon EOS R6</span>" → "Apagar")
    $textoBotao = trim(strip_tags(preg_replace('/<span class="sr-only">.*?<\/span>/s', '', (string) $slot)));
@endphp

<form method="POST" action="{{ $action }}" class="inline"
      @if ($confirmar)
          data-confirmar="{{ $confirmar }}"
          data-confirmar-botao="{{ $confirmarBotao ?? $textoBotao }}"
          data-confirmar-estilo="{{ $estilo }}"
      @endif>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <button type="submit" {{ $attributes->class([
        'inline-flex items-center justify-center rounded-md border px-3 py-1.5 text-[0.7rem] font-semibold uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-offset-2 transition ease-in-out duration-150',
        'bg-gray-800 border-transparent text-white hover:bg-gray-700 focus:ring-indigo-500' => $estilo === 'primario',
        'bg-green-600 border-transparent text-white hover:bg-green-500 focus:ring-green-500' => $estilo === 'sucesso',
        'bg-red-600 border-transparent text-white hover:bg-red-500 focus:ring-red-500' => $estilo === 'perigo',
        'bg-white border-gray-300 text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-indigo-500' => $estilo === 'secundario',
    ]) }}>{{ $slot }}</button>
</form>
