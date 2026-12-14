{{-- Every reservation (RF08, #33): approve or refuse the pending ones. --}}
<x-app-layout title="Reservas">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Reservas</h1>
    </x-slot>

    <x-pagina>
        {{-- Results update as you type (filtrosAoVivo); without JavaScript the button submits the form. --}}
        <form method="GET" action="{{ route('gestao.reservas.index') }}" class="flex flex-wrap items-end gap-3" role="search"
            x-data="filtrosAoVivo" x-on:input="alterado($event)" x-on:submit.prevent="atualizar()">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <div class="w-full sm:w-80">
                <x-input-label for="search" value="Pesquisar utilizador" />
                <div class="relative mt-1">
                    <x-text-input id="search" name="search" type="search" :value="request('search')" placeholder="Nome ou email do utilizador" class="block w-full pr-10" autocomplete="off" />
                    <x-botao-limpar campo="search" rotulo="a pesquisa" />
                </div>
            </div>
            <noscript><x-primary-button>Pesquisar</x-primary-button></noscript>
            <span x-cloak x-show="aCarregar" role="status" class="pb-2 text-sm text-gray-500">A procurar…</span>
        </form>

        {{-- Only this part is sent back to the live filters (fragment "resultados"). The tabs keep the search. --}}
        @fragment('resultados')
        <div id="resultados" class="space-y-6" aria-live="polite">
        <nav aria-label="Filtrar por estado" class="flex flex-wrap gap-2">
            @foreach (\App\View\Estado::opcoes('reserva') + ['todas' => 'Todas'] as $valor => $rotulo)
                @php($ativo = $estado === $valor)
                <a href="{{ route('gestao.reservas.index', array_filter(['estado' => $valor, 'search' => request('search')])) }}"
                   @if ($ativo) aria-current="page" @endif
                   @class([
                       'rounded-full px-3 py-1 text-sm font-medium',
                       'bg-gray-800 text-white' => $ativo,
                       'bg-white text-gray-700 shadow-sm hover:bg-gray-50' => ! $ativo,
                   ])>
                    {{ $rotulo }}
                    @if ($valor !== 'todas')
                        <span @class(['ms-1 text-xs', 'text-gray-300' => $ativo, 'text-gray-400' => ! $ativo])>{{ (int) ($contagens[$valor] ?? 0) }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <x-cartao sem-margem>
            @if ($reservas->isEmpty())
                <div class="p-6"><x-vazio>Não há reservas {{ $estado === 'todas' ? '' : 'neste estado' }}.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">N.º</th>
                        <th scope="col">Utilizador</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Período</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </x-slot>

                    @foreach ($reservas as $reserva)
                        <tr>
                            <td class="text-gray-500">#{{ $reserva->reservation_id }}</td>
                            <td>
                                <span class="font-medium text-gray-900">{{ $reserva->user->username }}</span>
                                <p class="text-xs text-gray-500">{{ $reserva->user->email }}</p>
                            </td>
                            <td class="min-w-48">
                                <x-nomes-equipamentos :equipamentos="$reserva->equipamentos" />
                                @if ($reserva->observations)
                                    <p class="mt-1 text-xs text-gray-500">«{{ $reserva->observations }}»</p>
                                @endif
                            </td>
                            <td>
                                <x-data-hora :valor="$reserva->start_date" /><br>
                                <span class="text-gray-500">até</span> <x-data-hora :valor="$reserva->end_date" />
                                {{-- Dates matter: warn when a pending request is already late --}}
                                @if ($reserva->state === 'pendente' && $reserva->start_date->lt(now()))
                                    <p class="mt-1 text-xs font-medium text-amber-700">
                                        {{ $reserva->end_date->lt(now()) ? 'O período já terminou.' : 'O período já começou.' }}
                                    </p>
                                @endif
                            </td>
                            <td>
                                <x-estado tipo="reserva" :valor="$reserva->state" />
                                @if ($reserva->emprestimo)
                                    <p class="mt-1 text-xs text-gray-500">{{ $reserva->emprestimo->devolucao ? 'Devolvida' : 'Levantada' }}</p>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($reserva->state === 'pendente')
                                    <div class="flex justify-end gap-2">
                                        <x-botao-acao :action="route('gestao.reservas.approve', $reserva)" estilo="sucesso">
                                            Aprovar<span class="sr-only"> reserva #{{ $reserva->reservation_id }}</span>
                                        </x-botao-acao>
                                        <x-botao-acao :action="route('gestao.reservas.refuse', $reserva)" estilo="perigo"
                                                      confirmar="Recusar a reserva #{{ $reserva->reservation_id }} de {{ $reserva->user->username }}?">
                                            Recusar<span class="sr-only"> reserva #{{ $reserva->reservation_id }}</span>
                                        </x-botao-acao>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        {{ $reservas->links() }}
        </div>
        @endfragment
    </x-pagina>
</x-app-layout>
