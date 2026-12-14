{{-- Pickups and returns (RF09, RF10, #34). --}}
<x-app-layout title="Levantamentos e devoluções">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Levantamentos e devoluções</h1>
    </x-slot>

    <x-pagina>
        <x-cartao titulo="Por levantar" sem-margem>
            @if ($porLevantar->isEmpty())
                <div class="p-6"><x-vazio>Não há reservas aprovadas à espera de levantamento.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Reserva</th>
                        <th scope="col">Utilizador</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Período</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </x-slot>
                    @foreach ($porLevantar as $reserva)
                        <tr>
                            <td class="text-gray-500">#{{ $reserva->reservation_id }}</td>
                            <td class="font-medium text-gray-900">{{ $reserva->user->username }}</td>
                            <td class="min-w-48"><x-nomes-equipamentos :equipamentos="$reserva->equipamentos" /></td>
                            <td>
                                <x-data-hora :valor="$reserva->start_date" /><br>
                                <span class="text-gray-500">até</span> <x-data-hora :valor="$reserva->end_date" />
                                @if ($reserva->start_date->gt(now()))
                                    <p class="mt-1 text-xs text-gray-500">Começa {{ $reserva->start_date->diffForHumans() }}.</p>
                                @elseif ($reserva->end_date->lt(now()))
                                    <p class="mt-1 text-xs font-medium text-amber-700">O período já terminou.</p>
                                @endif
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('gestao.emprestimos.store') }}"
                                      @if ($reserva->end_date->lt(now())) data-confirmar="O período desta reserva já terminou. Registar o levantamento mesmo assim?" data-confirmar-botao="Registar levantamento"
                                      @elseif ($reserva->start_date->gt(now())) data-confirmar="Esta reserva ainda não começou. Registar o levantamento antes do início?" data-confirmar-botao="Registar levantamento" @endif>
                                    @csrf
                                    <input type="hidden" name="reservation_id" value="{{ $reserva->reservation_id }}">
                                    <x-primary-button class="whitespace-nowrap">
                                        Registar levantamento<span class="sr-only"> da reserva #{{ $reserva->reservation_id }}</span>
                                    </x-primary-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        <x-cartao titulo="Por devolver" sem-margem>
            @if ($emCurso->isEmpty())
                <div class="p-6"><x-vazio>Não há equipamento emprestado.</x-vazio></div>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($emCurso as $emprestimo)
                        @php
                            $atrasado = $emprestimo->reserva->end_date->lt(now());
                            $erros = $errors->getBag('devolucao'.$emprestimo->loan_id);
                        @endphp
                        <li class="p-4 sm:px-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="text-sm">
                                    <p class="font-medium text-gray-900">
                                        {{ $emprestimo->reserva->user->username }} ·
                                        <x-nomes-equipamentos :equipamentos="$emprestimo->reserva->equipamentos" />
                                    </p>
                                    <p class="text-gray-500">
                                        Reserva #{{ $emprestimo->reservation_id }} · levantado em <x-data-hora :valor="$emprestimo->picked_up_at" />
                                        @if ($emprestimo->manager)
                                            por {{ $emprestimo->manager->username }}
                                        @endif
                                    </p>
                                    <p @class(['font-medium text-red-700' => $atrasado, 'text-gray-500' => ! $atrasado])>
                                        Devolver até <x-data-hora :valor="$emprestimo->reserva->end_date" />
                                        @if ($atrasado)
                                            ({{ $emprestimo->reserva->end_date->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE) }} de atraso)
                                        @endif
                                    </p>
                                </div>
                                <x-estado tipo="emprestimo" :valor="$atrasado ? 'em_atraso' : 'em_curso'" />
                            </div>

                            <details class="mt-3 group" @if ($erros->any()) open @endif>
                                <summary class="inline-flex cursor-pointer items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-[0.7rem] font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    Registar devolução<span class="sr-only"> do empréstimo da reserva #{{ $emprestimo->reservation_id }}</span>
                                </summary>

                                <form method="POST" action="{{ route('gestao.emprestimos.devolver', $emprestimo) }}" class="mt-3 grid gap-4 sm:grid-cols-3 rounded-md border border-gray-200 bg-gray-50 p-4">
                                    @csrf
                                    <div>
                                        <x-input-label for="final_state_{{ $emprestimo->loan_id }}" value="Estado final" />
                                        <x-select id="final_state_{{ $emprestimo->loan_id }}" name="final_state" class="mt-1 block w-full" required>
                                            @foreach ($estadosFinais as $valor => $rotulo)
                                                <option value="{{ $valor }}" @selected(($erros->any() ? old('final_state') : 'bom') === $valor)>{{ $rotulo }}</option>
                                            @endforeach
                                        </x-select>
                                        <x-input-error :messages="$erros->get('final_state')" class="mt-2" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-input-label for="observations_{{ $emprestimo->loan_id }}" value="Observações (opcional)" />
                                        <x-textarea id="observations_{{ $emprestimo->loan_id }}" name="observations" class="mt-1 block w-full" rows="2" maxlength="1000">{{ $erros->any() ? old('observations') : '' }}</x-textarea>
                                        <x-input-error :messages="$erros->get('observations')" class="mt-2" />
                                    </div>
                                    <p class="sm:col-span-3 text-xs text-gray-500">
                                        Data da devolução: agora. «Danificado» envia o equipamento para manutenção; «Bom» e «Incompleto» deixam-no disponível.
                                    </p>
                                    <div class="sm:col-span-3">
                                        <x-primary-button>Confirmar devolução</x-primary-button>
                                    </div>
                                </form>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-cartao>

        <x-cartao titulo="Últimas devoluções" sem-margem>
            @if ($devolucoes->isEmpty())
                <div class="p-6"><x-vazio>Ainda não há devoluções.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Utilizador</th>
                        <th scope="col">Equipamento</th>
                        <th scope="col">Devolver até</th>
                        <th scope="col">Devolvido</th>
                        <th scope="col">Estado final</th>
                    </x-slot>
                    @foreach ($devolucoes as $devolucao)
                        @php($reserva = $devolucao->emprestimo->reserva)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $reserva->user->username }}</td>
                            <td><x-nomes-equipamentos :equipamentos="$reserva->equipamentos" /></td>
                            <td><x-data-hora :valor="$reserva->end_date" /></td>
                            <td>
                                <x-data-hora :valor="$devolucao->returned_at" />
                                @if ($devolucao->returned_at->gt($reserva->end_date))
                                    <p class="text-xs font-medium text-amber-700">Com atraso</p>
                                @endif
                            </td>
                            <td>
                                <x-estado tipo="devolucao" :valor="$devolucao->final_state" />
                                @if ($devolucao->observations)
                                    <p class="mt-1 text-xs text-gray-500">{{ $devolucao->observations }}</p>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>
    </x-pagina>
</x-app-layout>
