{{-- User dashboard (RF07, #32): active reservations, what to return and recent history. --}}
<x-app-layout title="Painel">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Olá, {{ auth()->user()->username }}</h1>
            {{-- Reservations start from the catalogue (search, availability, then "Reservar") --}}
            <x-botao-link :href="route('catalogo.index')">Nova reserva</x-botao-link>
        </div>
    </x-slot>

    <x-pagina>
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['Reservas ativas', $reservasAtivas->count(), 'text-gray-900'],
                ['À espera de aprovação', $pendentes, 'text-amber-700'],
                ['Por devolver', $porDevolver->count(), 'text-blue-700'],
                ['Em atraso', $emAtraso, $emAtraso > 0 ? 'text-red-700' : 'text-gray-900'],
            ] as [$rotulo, $valor, $cor])
                <div class="bg-white shadow-sm rounded-lg p-4 sm:p-5">
                    <dt class="text-sm text-gray-500">{{ $rotulo }}</dt>
                    <dd class="mt-1 text-3xl font-semibold {{ $cor }}">{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($emAtraso > 0)
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                Tem {{ $emAtraso === 1 ? 'um empréstimo' : $emAtraso.' empréstimos' }} em atraso. Devolva o equipamento o mais depressa possível.
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <x-cartao titulo="Próximas devoluções">
                @forelse ($porDevolver as $emprestimo)
                    @php($atrasado = $emprestimo->reserva->end_date->lt(now()))
                    <div class="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0 last:pb-0 border-b last:border-b-0 border-gray-100">
                        <div>
                            <p class="font-medium text-gray-900"><x-nomes-equipamentos :equipamentos="$emprestimo->reserva->equipamentos" /></p>
                            <p class="text-sm text-gray-500">
                                Devolver até <x-data-hora :valor="$emprestimo->reserva->end_date" />
                                <span class="text-gray-400">({{ $emprestimo->reserva->end_date->diffForHumans() }})</span>
                            </p>
                        </div>
                        <x-estado tipo="emprestimo" :valor="$atrasado ? 'em_atraso' : 'em_curso'" />
                    </div>
                @empty
                    <x-vazio>Não tem equipamento por devolver.</x-vazio>
                @endforelse
            </x-cartao>

            <x-cartao titulo="Reservas ativas">
                <x-slot name="acoes">
                    <a href="{{ route('reservas.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Ver todas</a>
                </x-slot>

                @forelse ($reservasAtivas as $reserva)
                    <div class="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0 last:pb-0 border-b last:border-b-0 border-gray-100">
                        <div>
                            <p class="font-medium text-gray-900"><x-nomes-equipamentos :equipamentos="$reserva->equipamentos" /></p>
                            <p class="text-sm text-gray-500">
                                <x-data-hora :valor="$reserva->start_date" /> – <x-data-hora :valor="$reserva->end_date" />
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($reserva->emprestimo)
                                <span class="text-xs text-gray-500">Levantada</span>
                            @endif
                            <x-estado tipo="reserva" :valor="$reserva->state" />
                        </div>
                    </div>
                @empty
                    <x-vazio>
                        Não tem reservas ativas.
                        <a href="{{ route('catalogo.index') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ver o catálogo</a>
                    </x-vazio>
                @endforelse
            </x-cartao>
        </div>

        <x-cartao titulo="Últimas devoluções">
            <x-slot name="acoes">
                <a href="{{ route('historico.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Ver histórico</a>
            </x-slot>

            @forelse ($ultimasDevolucoes as $devolucao)
                <div class="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0 last:pb-0 border-b last:border-b-0 border-gray-100">
                    <div>
                        <p class="font-medium text-gray-900"><x-nomes-equipamentos :equipamentos="$devolucao->emprestimo->reserva->equipamentos" /></p>
                        <p class="text-sm text-gray-500">Devolvido em <x-data-hora :valor="$devolucao->returned_at" /></p>
                    </div>
                    <x-estado tipo="devolucao" :valor="$devolucao->final_state" />
                </div>
            @empty
                <x-vazio>Ainda não devolveu nenhum equipamento.</x-vazio>
            @endforelse
        </x-cartao>
    </x-pagina>
</x-app-layout>
