{{-- Maintenance periods (RF11, #35). --}}
<x-app-layout title="Manutenções">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Manutenções</h1>
            <x-botao-link :href="route('gestao.manutencoes.create')">Nova manutenção</x-botao-link>
        </div>
    </x-slot>

    <x-pagina>
        <nav aria-label="Filtrar manutenções" class="flex flex-wrap gap-2">
            @foreach (['em_curso' => 'Em curso', 'agendada' => 'Agendadas', 'terminada' => 'Terminadas', 'todas' => 'Todas'] as $valor => $rotulo)
                @php($ativo = $estado === $valor)
                <a href="{{ route('gestao.manutencoes.index', ['estado' => $valor]) }}"
                   @if ($ativo) aria-current="page" @endif
                   @class([
                       'rounded-full px-3 py-1 text-sm font-medium',
                       'bg-gray-800 text-white' => $ativo,
                       'bg-white text-gray-700 shadow-sm hover:bg-gray-50' => ! $ativo,
                   ])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <x-cartao sem-margem>
            @if ($manutencoes->isEmpty())
                <div class="p-6"><x-vazio>Não há manutenções {{ $estado === 'todas' ? 'registadas' : 'nesta lista' }}.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Equipamento</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Início</th>
                        <th scope="col">Fim</th>
                        <th scope="col">Situação</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </x-slot>

                    @foreach ($manutencoes as $manutencao)
                        @php($situacao = \App\View\Estado::daManutencao($manutencao))
                        <tr>
                            <td>
                                <span class="font-medium text-gray-900">{{ $manutencao->equipamento->brand }} {{ $manutencao->equipamento->model }}</span>
                                <p class="text-xs text-gray-500">N.º {{ $manutencao->equipamento->serial_number }}</p>
                            </td>
                            <td class="min-w-48">{{ $manutencao->motive }}</td>
                            <td><x-data-hora :valor="$manutencao->start_date" /></td>
                            <td><x-data-hora :valor="$manutencao->end_date" vazio="Sem data de fim" class="text-gray-500" /></td>
                            <td><x-estado tipo="manutencao" :valor="$situacao" /></td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    @if ($situacao !== 'terminada')
                                        <x-botao-link :href="route('gestao.manutencoes.edit', $manutencao)" estilo="secundario" pequeno>
                                            Editar<span class="sr-only"> manutenção de {{ $manutencao->equipamento->brand }} {{ $manutencao->equipamento->model }}</span>
                                        </x-botao-link>
                                    @endif
                                    @if ($situacao === 'em_curso')
                                        <x-botao-acao :action="route('gestao.manutencoes.finish', $manutencao)" estilo="sucesso"
                                                      confirmar="Terminar agora a manutenção de {{ $manutencao->equipamento->brand }} {{ $manutencao->equipamento->model }}?">
                                            Terminar
                                        </x-botao-acao>
                                    @endif
                                    @if ($manutencao->canBeDeleted())
                                        <x-botao-acao :action="route('gestao.manutencoes.destroy', $manutencao)" method="DELETE" estilo="perigo"
                                                      confirmar="Apagar esta manutenção agendada?">
                                            Apagar
                                        </x-botao-acao>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        {{ $manutencoes->links() }}

        <p class="text-sm text-gray-500">
            Enquanto dura, uma manutenção torna o equipamento indisponível para reservas (RN02). Sem data de fim, fica indisponível até ser terminada.
            Só se apagam manutenções que ainda não começaram.
        </p>
    </x-pagina>
</x-app-layout>
