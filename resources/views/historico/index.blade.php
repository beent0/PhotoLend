{{-- The user's loans and returns (RF06, #31). Due date = the reservation's end_date (note 003). --}}
<x-app-layout title="Histórico">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Histórico de empréstimos e devoluções</h1>
    </x-slot>

    <x-pagina>
        <x-cartao sem-margem>
            @if ($emprestimos->isEmpty())
                <div class="p-6">
                    <x-vazio>Ainda não levantou nenhum equipamento.</x-vazio>
                </div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Equipamento</th>
                        <th scope="col">Levantado</th>
                        <th scope="col">Devolver até</th>
                        <th scope="col">Devolvido</th>
                        <th scope="col">Situação</th>
                    </x-slot>

                    @foreach ($emprestimos as $emprestimo)
                        @php($situacao = \App\View\Estado::doEmprestimo($emprestimo))
                        <tr>
                            <td class="min-w-48">
                                <x-nomes-equipamentos :equipamentos="$emprestimo->reserva->equipamentos" class="font-medium text-gray-900" />
                                <p class="text-xs text-gray-500">Reserva #{{ $emprestimo->reservation_id }}</p>
                            </td>
                            <td><x-data-hora :valor="$emprestimo->picked_up_at" /></td>
                            <td><x-data-hora :valor="$emprestimo->reserva->end_date" /></td>
                            <td>
                                @if ($emprestimo->devolucao)
                                    <x-data-hora :valor="$emprestimo->devolucao->returned_at" />
                                    <div class="mt-1">
                                        <x-estado tipo="devolucao" :valor="$emprestimo->devolucao->final_state" />
                                    </div>
                                    @if ($emprestimo->devolucao->observations)
                                        <p class="mt-1 text-xs text-gray-500">{{ $emprestimo->devolucao->observations }}</p>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td><x-estado tipo="emprestimo" :valor="$situacao" /></td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        {{ $emprestimos->links() }}
    </x-pagina>
</x-app-layout>
