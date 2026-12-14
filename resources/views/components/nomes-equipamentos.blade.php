{{-- "Canon EOS R6, Sony 24-70mm": the equipment of a reservation, in one line. --}}
@props(['equipamentos'])

<span {{ $attributes }}>{{ $equipamentos->map(fn ($e) => $e->brand.' '.$e->model)->join(', ') }}</span>
