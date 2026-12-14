{{-- Catalogue (RF02, RF03, #27, #28): search, filters and availability for a period. --}}
<x-app-layout title="Catálogo">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Catálogo</h1>
            @if ($podeGerir)
                <x-botao-link :href="route('admin.equipamentos.create')">Novo equipamento</x-botao-link>
            @endif
        </div>
    </x-slot>

    <x-pagina>
        <x-cartao>
            {{-- With JavaScript the results update as you type or choose (filtrosAoVivo); without it, the button submits the form. --}}
            <form method="GET" action="{{ route('catalogo.index') }}" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4" role="search"
                x-data="filtrosAoVivo" x-on:input="alterado($event)" x-on:submit.prevent="atualizar()">
                @foreach ($selecao->equipamentos as $id)
                    <input type="hidden" name="equipamentos[]" value="{{ $id }}">
                @endforeach
                <div class="lg:col-span-2">
                    <x-input-label for="search" value="Pesquisar" />
                    <div class="relative mt-1">
                        <x-text-input id="search" name="search" type="search" class="block w-full pr-10" :value="request('search')" placeholder="Nome, marca, n.º de série ou categoria" autocomplete="off" />
                        <x-botao-limpar campo="search" rotulo="a pesquisa" />
                    </div>
                    <x-input-error :messages="$errors->get('search')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="categoria" value="Categoria" />
                    <div class="relative mt-1">
                        <x-select id="categoria" name="categoria" class="block w-full pr-16">
                            <option value="">Todas</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->category_id }}" @selected((string) request('categoria') === (string) $categoria->category_id)>{{ $categoria->category_name }}</option>
                            @endforeach
                        </x-select>
                        <x-botao-limpar campo="categoria" rotulo="a categoria" direita="right-7" />
                    </div>
                </div>

                <div>
                    <x-input-label for="estado" value="Estado atual" />
                    <div class="relative mt-1">
                        <x-select id="estado" name="estado" class="block w-full pr-16">
                            <option value="">Todos</option>
                            @foreach ($estados as $valor => $rotulo)
                                <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $rotulo }}</option>
                            @endforeach
                        </x-select>
                        <x-botao-limpar campo="estado" rotulo="o estado" direita="right-7" />
                    </div>
                    <x-input-error :messages="$errors->get('estado')" class="mt-2" />
                </div>

                <fieldset class="md:col-span-2 lg:col-span-4 flex flex-wrap items-end gap-4 rounded-md border border-gray-200 p-4">
                    <legend class="px-1 text-sm font-medium text-gray-700">Disponível entre (opcional)</legend>

                    <div class="w-full sm:w-60">
                        <x-input-label for="inicio" value="Início" />
                        <div class="relative mt-1">
                            <x-text-input id="inicio" name="inicio" type="datetime-local" class="block w-full pr-10" :value="old('inicio', request('inicio'))" />
                            <x-botao-limpar campo="inicio" rotulo="o início" direita="right-0" />
                        </div>
                        <x-input-error :messages="$errors->get('inicio')" class="mt-2" />
                        <p x-cloak x-show="erros.inicio" x-text="erros.inicio?.[0]" class="mt-2 text-sm text-red-600"></p>
                    </div>

                    <div class="w-full sm:w-60">
                        <x-input-label for="fim" value="Fim" />
                        <div class="relative mt-1">
                            <x-text-input id="fim" name="fim" type="datetime-local" data-depois-de="inicio" class="block w-full pr-10" :value="old('fim', request('fim'))" />
                            <x-botao-limpar campo="fim" rotulo="o fim" direita="right-0" />
                        </div>
                        <x-input-error :messages="$errors->get('fim')" class="mt-2" />
                        <p x-cloak x-show="erros.fim" x-text="erros.fim?.[0]" class="mt-2 text-sm text-red-600"></p>
                    </div>

                    <p class="min-w-[16rem] flex-1 self-center text-sm text-gray-500">
                        <span x-cloak x-show="periodoIncompleto" class="block font-medium text-amber-700">Indique o início e o fim para filtrar pelo período.</span>
                        Mostra só o equipamento livre em todo o período: sem reservas aprovadas nem manutenções.
                    </p>
                </fieldset>

                <div class="md:col-span-2 lg:col-span-4 flex flex-wrap items-center gap-3">
                    <noscript><x-primary-button>Pesquisar</x-primary-button></noscript>
                    <x-botao-link :href="route('catalogo.index', $selecao->manter())" estilo="secundario" x-on:click.prevent="limparTudo()">Limpar tudo</x-botao-link>
                    <span x-cloak x-show="aCarregar" role="status" class="text-sm text-gray-500">A procurar…</span>
                </div>
            </form>
        </x-cartao>

        {{-- Only this part is sent back to the live search (fragment "resultados"). --}}
        @fragment('resultados')
        <div id="resultados" class="space-y-6" aria-live="polite">
            @if ($podeReservar && $selecao->ativa())
                {{-- Came from "Adicionar equipamento" on the new reservation page --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p>
                        A juntar equipamento a uma nova reserva
                        ({{ count($selecao->equipamentos) === 1 ? '1 escolhido' : count($selecao->equipamentos).' escolhidos' }}).
                        Carregue em «Adicionar» no que quer juntar.
                    </p>
                    <x-botao-link :href="route('reservas.create', $selecao->reservar(inicio: request('inicio'), fim: request('fim')))" estilo="secundario" pequeno>Voltar à reserva</x-botao-link>
                </div>
            @endif

            @if ($periodo)
                <div role="status" class="rounded-md border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                    {{ $equipamentos->total() === 1 ? '1 equipamento disponível' : $equipamentos->total().' equipamentos disponíveis' }}
                    de <x-data-hora :valor="$periodo[0]" /> a <x-data-hora :valor="$periodo[1]" />.
                </div>
            @endif

            @if ($equipamentos->isEmpty())
                <x-cartao>
                    <x-vazio>Nenhum equipamento corresponde à pesquisa.</x-vazio>
                </x-cartao>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($equipamentos as $equipamento)
                        <li class="flex flex-col rounded-lg bg-white p-5 shadow-sm">
                            {{-- Photos: the cover, and with more than one, arrows to go through them (without JavaScript only the cover) --}}
                            @php($fotos = $equipamento->imagens)
                            <div class="relative -mx-5 -mt-5 mb-4" x-data="{ atual: 0, total: {{ $fotos->count() }} }">
                                <a href="{{ route('catalogo.show', $selecao->manter(['equipamento' => $equipamento, 'inicio' => request('inicio'), 'fim' => request('fim')])) }}" tabindex="-1" aria-hidden="true" class="block">
                                    @if ($fotos->count() > 1)
                                        <div class="aspect-[4/3] overflow-hidden rounded-t-lg bg-gray-100">
                                            @foreach ($fotos as $foto)
                                                <img src="{{ $foto->url() }}" alt="" loading="lazy" class="h-full w-full object-cover"
                                                    @unless ($loop->first) x-cloak @endunless x-show="atual === {{ $loop->index }}">
                                            @endforeach
                                        </div>
                                    @else
                                        <x-capa-equipamento :equipamento="$equipamento" class="aspect-[4/3] rounded-t-lg" />
                                    @endif
                                </a>
                                @if ($fotos->count() > 1)
                                    <div x-cloak class="absolute inset-x-0 bottom-3 flex items-center justify-center gap-2">
                                        <button type="button" x-on:click="atual = (atual - 1 + total) % total"
                                            class="rounded-full bg-white/90 p-1.5 text-gray-700 shadow hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" /></svg>
                                            <span class="sr-only">Imagem anterior de {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                        </button>
                                        <span class="rounded-full bg-black/50 px-2 py-0.5 text-xs font-medium text-white tabular-nums" x-text="(atual + 1) + ' / ' + total" aria-live="polite"></span>
                                        <button type="button" x-on:click="atual = (atual + 1) % total"
                                            class="rounded-full bg-white/90 p-1.5 text-gray-700 shadow hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                                            <span class="sr-only">Imagem seguinte de {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-indigo-600">{{ $equipamento->categoria->category_name }}</p>
                                    <h2 class="mt-1 font-semibold text-gray-900">
                                        <a href="{{ route('catalogo.show', $selecao->manter(['equipamento' => $equipamento, 'inicio' => request('inicio'), 'fim' => request('fim')])) }}" class="hover:underline">{{ $equipamento->brand }} {{ $equipamento->model }}</a>
                                    </h2>
                                    <p class="text-xs text-gray-500">N.º de série {{ $equipamento->serial_number }}</p>
                                </div>
                                <x-estado tipo="equipamento" :valor="$equipamento->state" />
                            </div>

                            @if ($equipamento->description)
                                <p class="mt-3 text-sm text-gray-600 line-clamp-3">{{ $equipamento->description }}</p>
                            @endif

                            <div class="mt-auto pt-4 flex flex-wrap gap-2">
                                <x-botao-link :href="route('catalogo.show', $selecao->manter(['equipamento' => $equipamento, 'inicio' => request('inicio'), 'fim' => request('fim')]))" estilo="secundario" pequeno>
                                    Detalhes<span class="sr-only"> de {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                </x-botao-link>
                                @if ($selecao->tem($equipamento->equipment_id))
                                    <span class="inline-flex items-center gap-1 px-2 text-xs font-medium text-green-700">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>
                                        Na reserva
                                    </span>
                                @elseif ($podeReservar && $equipamento->state !== 'inativo')
                                    <x-botao-link :href="route('reservas.create', $selecao->reservar($equipamento->equipment_id, request('inicio'), request('fim')))" pequeno>
                                        {{ $selecao->ativa() ? 'Adicionar' : 'Reservar' }}<span class="sr-only"> {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                    </x-botao-link>
                                @endif
                                @if ($podeGerir)
                                    {{-- Admin actions on the right of the card --}}
                                    <div class="ms-auto flex gap-2">
                                    <x-botao-link :href="route('admin.equipamentos.edit', $equipamento)" estilo="secundario" pequeno>
                                        Editar<span class="sr-only"> {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                    </x-botao-link>
                                    <x-botao-acao :action="route('admin.equipamentos.destroy', $equipamento)" method="DELETE" estilo="perigo"
                                                  confirmar="Apagar {{ $equipamento->brand }} {{ $equipamento->model }} ({{ $equipamento->serial_number }})?">
                                        Apagar<span class="sr-only"> {{ $equipamento->brand }} {{ $equipamento->model }}</span>
                                    </x-botao-acao>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{ $equipamentos->links() }}
            @endif
        </div>
        @endfragment
    </x-pagina>
</x-app-layout>
