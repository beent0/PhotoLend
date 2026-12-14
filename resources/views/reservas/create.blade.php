{{-- Create a reservation (RF04, #29). The rules are checked by Reserva::book(). --}}
<x-app-layout title="Nova reserva">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Nova reserva</h1>
    </x-slot>

    <x-pagina largura="max-w-4xl">
        {{-- novaReserva (resources/js/nova-reserva.js): "Adicionar" and "Remover" keep what is typed in the form. --}}
        <form method="POST" action="{{ route('reservas.store') }}" class="space-y-6" x-data="novaReserva">
            @csrf

            <x-cartao titulo="Período">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="start_date" value="Início" />
                        {{-- Not in the past (Reserva::book) --}}
                        <x-text-input id="start_date" name="start_date" type="datetime-local" :min="now()->format('Y-m-d\TH:i')" class="mt-1 block w-full" :value="old('start_date', $inicio)" required />
                        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="end_date" value="Fim (devolução)" />
                        <x-text-input id="end_date" name="end_date" type="datetime-local" data-depois-de="start_date" :min="now()->format('Y-m-d\TH:i')" class="mt-1 block w-full" :value="old('end_date', $fim)" required />
                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                    </div>
                </div>
                <p class="mt-3 text-sm text-gray-500">
                    O início não pode ser no passado e o fim tem de ser depois do início. O equipamento tem de ser devolvido até à data de fim.
                </p>
            </x-cartao>

            <x-cartao titulo="Equipamento">
                <x-input-error :messages="array_merge($errors->get('equipamentos'), $errors->get('equipamentos.*'))" class="mb-4" />

                @if ($escolhidos->isEmpty())
                    <x-vazio>Ainda não escolheu equipamento. Procure no catálogo e carregue em «Reservar».</x-vazio>
                @else
                    <ul class="-my-3 divide-y divide-gray-100" aria-label="Equipamento a reservar">
                        @foreach ($escolhidos as $equipamento)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <input type="hidden" name="equipamentos[]" value="{{ $equipamento->equipment_id }}">
                                <x-capa-equipamento :equipamento="$equipamento" class="h-12 w-16 shrink-0 rounded" />
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="font-medium text-gray-900">{{ $equipamento->brand }} {{ $equipamento->model }}</p>
                                    <p class="text-gray-500">{{ $equipamento->categoria->category_name }} · N.º {{ $equipamento->serial_number }} · {{ \App\View\Estado::label('equipamento', $equipamento->state) }} agora</p>
                                </div>
                                <x-botao-link estilo="secundario" pequeno
                                    :href="route('reservas.create', $selecao->sem($equipamento->equipment_id)->reservar(inicio: $inicio, fim: $fim))"
                                    x-on:click.prevent="irPara('{{ route('reservas.create') }}', {{ $equipamento->equipment_id }})">
                                    Remover<span class="sr-only"> {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                </x-botao-link>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
                    <x-botao-link estilo="secundario"
                        :href="route('catalogo.index', $selecao->manter(['inicio' => $inicio, 'fim' => $fim]))"
                        x-on:click.prevent="irPara('{{ route('catalogo.index') }}')">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                        Adicionar equipamento
                    </x-botao-link>
                    <p class="text-sm text-gray-500">Abre o catálogo com o período escolhido: só aparece o equipamento livre nessas datas.</p>
                </div>
            </x-cartao>

            <x-cartao titulo="Observações">
                <x-input-label for="observations" value="Observações (opcional)" class="sr-only" />
                <x-textarea id="observations" name="observations" class="block w-full" maxlength="1000" placeholder="Para que projeto é, se precisa de algum acessório...">{{ old('observations') }}</x-textarea>
                <x-input-error :messages="$errors->get('observations')" class="mt-2" />
            </x-cartao>

            <div class="flex flex-wrap items-center gap-3">
                <x-primary-button>Pedir reserva</x-primary-button>
                <x-botao-link :href="route('reservas.index')" estilo="secundario">Cancelar</x-botao-link>
                <p class="text-sm text-gray-500">A reserva fica pendente até um gestor a aprovar.</p>
            </div>
        </form>
    </x-pagina>
</x-app-layout>
