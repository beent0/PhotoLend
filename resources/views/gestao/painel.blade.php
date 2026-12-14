{{-- Management dashboard (RF12, #36): equipment by state, loans, overdue and reservations per user. --}}
<x-app-layout title="Painel de gestão">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Painel de gestão</h1>
    </x-slot>

    <x-pagina>
        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('gestao.reservas.index') }}" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-indigo-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <p class="text-sm text-gray-500">Reservas por aprovar</p>
                <p class="mt-1 text-3xl font-semibold {{ $pendentes > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ $pendentes }}</p>
            </a>
            <a href="{{ route('gestao.emprestimos.index') }}" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-indigo-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <p class="text-sm text-gray-500">Aprovadas por levantar</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $porLevantar }}</p>
            </a>
            <a href="{{ route('gestao.emprestimos.index') }}" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-indigo-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <p class="text-sm text-gray-500">Empréstimos em curso</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">
                    {{ $emCurso->count() }}
                    @if ($emAtraso->isNotEmpty())
                        <span class="text-base font-medium text-red-700">· {{ $emAtraso->count() }} em atraso</span>
                    @endif
                </p>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-cartao titulo="Equipamento por estado">
                <ul class="space-y-3">
                    @foreach ($porEstado as $estado => $total)
                        @php($percentagem = $totalEquipamentos > 0 ? round($total / $totalEquipamentos * 100) : 0)
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <x-estado tipo="equipamento" :valor="$estado" />
                                <span class="font-medium text-gray-900">{{ $total }}</span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100" aria-hidden="true">
                                <div @class([
                                    'h-2 rounded-full',
                                    'bg-green-500' => $estado === 'disponivel',
                                    'bg-blue-500' => $estado === 'emprestado',
                                    'bg-amber-500' => $estado === 'manutencao',
                                    'bg-gray-400' => $estado === 'inativo',
                                ]) style="width: {{ $percentagem }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-sm text-gray-500">Total: {{ $totalEquipamentos }} equipamentos.</p>
            </x-cartao>

            <x-cartao titulo="Reservas por utilizador">
                @if ($porUtilizador->isEmpty())
                    <x-vazio>Ainda não há reservas.</x-vazio>
                @else
                    <x-tabela>
                        <x-slot name="cabecalho">
                            <th scope="col">Utilizador</th>
                            <th scope="col" class="text-right">Ativas</th>
                            <th scope="col" class="text-right">Total</th>
                        </x-slot>
                        @foreach ($porUtilizador as $utilizador)
                            <tr>
                                <td>
                                    <a href="{{ route('gestao.reservas.index', ['estado' => 'todas', 'search' => $utilizador->username]) }}" class="font-medium text-indigo-600 hover:text-indigo-800">{{ $utilizador->username }}</a>
                                </td>
                                <td class="text-right">{{ $utilizador->reservas_ativas_count }}</td>
                                <td class="text-right">{{ $utilizador->reservas_count }}</td>
                            </tr>
                        @endforeach
                    </x-tabela>
                    <p class="mt-3 text-xs text-gray-500">Os 10 utilizadores com mais reservas. Ativas: pendentes ou aprovadas, por terminar e por devolver.</p>
                @endif
            </x-cartao>
        </div>

        <x-cartao titulo="Empréstimos em atraso" sem-margem>
            @if ($emAtraso->isEmpty())
                <div class="p-6"><x-vazio>Não há empréstimos em atraso.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Utilizador</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Devolver até</th>
                        <th scope="col">Atraso</th>
                    </x-slot>
                    @foreach ($emAtraso as $emprestimo)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $emprestimo->reserva->user->username }}</td>
                            <td><x-nomes-equipamentos :equipamentos="$emprestimo->reserva->equipamentos" /></td>
                            <td><x-data-hora :valor="$emprestimo->reserva->end_date" /></td>
                            <td class="text-red-700 whitespace-nowrap">{{ $emprestimo->reserva->end_date->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        <x-cartao titulo="Empréstimos em curso" sem-margem>
            @if ($emCurso->isEmpty())
                <div class="p-6"><x-vazio>Não há equipamento emprestado.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Utilizador</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Levantado</th>
                        <th scope="col">Devolver até</th>
                        <th scope="col">Situação</th>
                    </x-slot>
                    @foreach ($emCurso->sortBy(fn ($e) => $e->reserva->end_date) as $emprestimo)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $emprestimo->reserva->user->username }}</td>
                            <td><x-nomes-equipamentos :equipamentos="$emprestimo->reserva->equipamentos" /></td>
                            <td><x-data-hora :valor="$emprestimo->picked_up_at" /></td>
                            <td><x-data-hora :valor="$emprestimo->reserva->end_date" /></td>
                            <td><x-estado tipo="emprestimo" :valor="$emprestimo->reserva->end_date->lt(now()) ? 'em_atraso' : 'em_curso'" /></td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>
    </x-pagina>
</x-app-layout>
