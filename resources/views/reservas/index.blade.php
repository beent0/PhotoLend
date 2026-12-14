{{-- The user's reservations (RF05, #30), with cancel while not picked up. --}}
<x-app-layout title="Minhas reservas">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Minhas reservas</h1>
            {{-- Reservations start from the catalogue (search, availability, then "Reservar") --}}
            <x-botao-link :href="route('catalogo.index')">Nova reserva</x-botao-link>
        </div>
    </x-slot>

    <x-pagina>
        <nav aria-label="Filtrar por estado" class="flex flex-wrap gap-2">
            @foreach (['' => 'Todas'] + \App\View\Estado::opcoes('reserva') as $valor => $rotulo)
                @php($ativo = (string) request('estado') === (string) $valor)
                <a href="{{ route('reservas.index', array_filter(['estado' => $valor])) }}"
                   @if ($ativo) aria-current="page" @endif
                   @class([
                       'rounded-full px-3 py-1 text-sm font-medium',
                       'bg-gray-800 text-white' => $ativo,
                       'bg-white text-gray-700 shadow-sm hover:bg-gray-50' => ! $ativo,
                   ])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <x-cartao sem-margem>
            @if ($reservas->isEmpty())
                <div class="p-6">
                    <x-vazio>
                        Não tem reservas{{ request('estado') ? ' neste estado' : '' }}.
                        <a href="{{ route('catalogo.index') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ver o catálogo</a>
                    </x-vazio>
                </div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">N.º</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Período</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </x-slot>

                    @foreach ($reservas as $reserva)
                        <tr>
                            <td class="text-gray-500">#{{ $reserva->reservation_id }}</td>
                            <td class="min-w-48">
                                <x-nomes-equipamentos :equipamentos="$reserva->equipamentos" class="font-medium text-gray-900" />
                                @if ($reserva->observations)
                                    <p class="mt-1 text-xs text-gray-500">{{ $reserva->observations }}</p>
                                @endif
                            </td>
                            <td>
                                <x-data-hora :valor="$reserva->start_date" /><br>
                                <span class="text-gray-500">até</span> <x-data-hora :valor="$reserva->end_date" />
                            </td>
                            <td>
                                <x-estado tipo="reserva" :valor="$reserva->state" />
                                @if ($reserva->emprestimo)
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $reserva->emprestimo->devolucao ? 'Devolvida' : 'Levantada' }}
                                    </p>
                                @endif
                            </td>
                            <td class="text-right">
                                {{-- Same conditions as Reserva::cancel(); the model checks them again --}}
                                @if (in_array($reserva->state, ['pendente', 'aprovada'], true) && ! $reserva->emprestimo)
                                    <x-botao-acao :action="route('reservas.destroy', $reserva)" method="DELETE" estilo="secundario"
                                                  confirmar="Cancelar a reserva #{{ $reserva->reservation_id }}?" confirmar-botao="Cancelar reserva">
                                        Cancelar<span class="sr-only"> reserva #{{ $reserva->reservation_id }}</span>
                                    </x-botao-acao>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        {{ $reservas->links() }}
    </x-pagina>
</x-app-layout>
