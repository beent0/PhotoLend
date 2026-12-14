{{-- One equipment (RF03, #28): details, availability check and the periods already taken. --}}
<x-app-layout :title="$equipamento->brand.' '.$equipamento->model">
    <x-slot name="header">
        <nav aria-label="Caminho" class="text-sm text-gray-500">
            <a href="{{ route('catalogo.index', $selecao->manter(['inicio' => request('inicio'), 'fim' => request('fim')])) }}" class="hover:text-gray-700">Catálogo</a>
            <span aria-hidden="true">/</span>
            {{ $equipamento->categoria->category_name }}
        </nav>
        <div class="mt-1 flex flex-wrap items-center gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ $equipamento->brand }} {{ $equipamento->model }}</h1>
            <x-estado tipo="equipamento" :valor="$equipamento->state" />
            @if ($podeGerir)
                <x-botao-link :href="route('admin.equipamentos.edit', $equipamento)" estilo="secundario" pequeno class="ms-auto">Editar</x-botao-link>
            @endif
        </div>
    </x-slot>

    <x-pagina>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-1 space-y-6">
            {{-- Photos: the cover first; the small ones switch the big one (without JavaScript only the cover shows) --}}
            @if ($equipamento->imagens->isEmpty())
                <x-capa-equipamento :equipamento="$equipamento" class="aspect-[4/3] rounded-lg shadow-sm" />
            @else
                <div x-data="{ atual: 0 }" class="space-y-3">
                    <div class="overflow-hidden rounded-lg bg-gray-100 shadow-sm">
                        @foreach ($equipamento->imagens as $imagem)
                            <img src="{{ $imagem->url() }}" alt="{{ $equipamento->brand }} {{ $equipamento->model }}, imagem {{ $loop->iteration }} de {{ $loop->count }}"
                                @unless ($loop->first) x-cloak @endunless x-show="atual === {{ $loop->index }}"
                                class="aspect-[4/3] w-full object-contain">
                        @endforeach
                    </div>
                    @if ($equipamento->imagens->count() > 1)
                        <ul class="grid grid-cols-5 gap-2" aria-label="Escolher imagem">
                            @foreach ($equipamento->imagens as $imagem)
                                <li>
                                    <button type="button" x-on:click="atual = {{ $loop->index }}" :aria-current="atual === {{ $loop->index }}"
                                        :class="atual === {{ $loop->index }} ? 'ring-2 ring-indigo-500' : 'opacity-70 hover:opacity-100'"
                                        class="block w-full overflow-hidden rounded bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                        <img src="{{ $imagem->url() }}" alt="" class="aspect-square w-full object-cover">
                                        <span class="sr-only">Ver imagem {{ $loop->iteration }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <x-cartao titulo="Detalhes">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">Categoria</dt>
                        <dd class="text-gray-900">{{ $equipamento->categoria->category_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Marca e modelo</dt>
                        <dd class="text-gray-900">{{ $equipamento->brand }} {{ $equipamento->model }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Número de série</dt>
                        <dd class="text-gray-900">{{ $equipamento->serial_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Estado atual</dt>
                        <dd><x-estado tipo="equipamento" :valor="$equipamento->state" /></dd>
                    </div>
                    @if ($equipamento->description)
                        <div>
                            <dt class="text-gray-500">Descrição</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $equipamento->description }}</dd>
                        </div>
                    @endif
                </dl>
            </x-cartao>
            </div>

            <div class="lg:col-span-2 space-y-6">
                <x-cartao titulo="Verificar disponibilidade">
                    <form method="GET" action="{{ route('catalogo.show', $equipamento) }}" class="grid gap-4 sm:grid-cols-2">
                        @foreach ($selecao->equipamentos as $id)
                            <input type="hidden" name="equipamentos[]" value="{{ $id }}">
                        @endforeach
                        <div>
                            <x-input-label for="inicio" value="Início" />
                            <x-text-input id="inicio" name="inicio" type="datetime-local" class="mt-1 block w-full" :value="old('inicio', request('inicio'))" required />
                            <x-input-error :messages="$errors->get('inicio')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="fim" value="Fim" />
                            <x-text-input id="fim" name="fim" type="datetime-local" data-depois-de="inicio" class="mt-1 block w-full" :value="old('fim', request('fim'))" required />
                            <x-input-error :messages="$errors->get('fim')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-primary-button>Verificar</x-primary-button>
                        </div>
                    </form>

                    @if ($verificacao)
                        <div role="status" @class([
                            'mt-6 rounded-md border px-4 py-3 text-sm',
                            'border-green-200 bg-green-50 text-green-900' => $verificacao['disponivel'],
                            'border-red-200 bg-red-50 text-red-900' => ! $verificacao['disponivel'],
                        ])>
                            @if ($verificacao['disponivel'])
                                <p class="font-medium">Disponível de <x-data-hora :valor="$verificacao['inicio']" /> a <x-data-hora :valor="$verificacao['fim']" />.</p>
                                @if ($podeReservar)
                                <div class="mt-3">
                                    {{-- With a selection ("Adicionar equipamento"), this equipment joins it --}}
                                    <x-botao-link :href="route('reservas.create', $selecao->reservar($equipamento->equipment_id, $verificacao['inicio']->format('Y-m-d\TH:i'), $verificacao['fim']->format('Y-m-d\TH:i')))" pequeno>
                                        @if ($selecao->tem($equipamento->equipment_id))
                                            Voltar à reserva
                                        @elseif ($selecao->ativa())
                                            Adicionar à reserva
                                        @else
                                            Reservar neste período
                                        @endif
                                    </x-botao-link>
                                </div>
                                @endif
                            @else
                                <p class="font-medium">Indisponível de <x-data-hora :valor="$verificacao['inicio']" /> a <x-data-hora :valor="$verificacao['fim']" />.</p>
                                <ul class="mt-2 list-disc ps-5">
                                    @foreach ($verificacao['motivos'] as $motivo)
                                        <li>{{ $motivo }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </x-cartao>

                <x-cartao titulo="Períodos ocupados">
                    @if ($reservasOcupadas->isEmpty() && $manutencoes->isEmpty())
                        <x-vazio>Não há reservas aprovadas nem manutenções marcadas daqui para a frente.</x-vazio>
                    @else
                        <ul class="divide-y divide-gray-100 text-sm">
                            @foreach ($reservasOcupadas as $reserva)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span><x-data-hora :valor="$reserva->start_date" /> – <x-data-hora :valor="$reserva->end_date" /></span>
                                    <span class="text-gray-500">
                                        Reservado
                                        @if ($reserva->end_date->lt(now()))
                                            · ainda não devolvido
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                            @foreach ($manutencoes as $manutencao)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span><x-data-hora :valor="$manutencao->start_date" /> – <x-data-hora :valor="$manutencao->end_date" vazio="sem data de fim" /></span>
                                    <span class="text-gray-500">Manutenção</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-cartao>
            </div>
        </div>
    </x-pagina>
</x-app-layout>
