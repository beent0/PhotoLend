{{-- Create or edit equipment (RF14, #38). Same rules as the API (StoreEquipamentoRequest / UpdateEquipamentoRequest). --}}
@php
    $editar = $equipamento->exists;
    // Emprestado e em manutenção vêm dos fluxos de levantamento e manutenção: o administrador não os muda
    $estadoBloqueado = in_array($equipamento->state, ['emprestado', 'manutencao'], true);
@endphp

<x-app-layout :title="$editar ? 'Editar equipamento' : 'Novo equipamento'">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ $editar ? 'Editar equipamento' : 'Novo equipamento' }}</h1>
    </x-slot>

    <x-pagina largura="max-w-3xl">
        <x-cartao>
            <form method="POST" action="{{ $editar ? route('admin.equipamentos.update', $equipamento) : route('admin.equipamentos.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @if ($editar)
                    @method('PUT')
                @endif

                <div>
                    <x-input-label for="category_id" value="Categoria" />
                    <x-select id="category_id" name="category_id" class="mt-1 block w-full" required>
                        <option value="">Escolha a categoria</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->category_id }}" @selected((string) old('category_id', $equipamento->category_id) === (string) $categoria->category_id)>{{ $categoria->category_name }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="brand" value="Marca" />
                        <x-text-input id="brand" name="brand" type="text" class="mt-1 block w-full" :value="old('brand', $equipamento->brand)" maxlength="100" required />
                        <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="model" value="Modelo" />
                        <x-text-input id="model" name="model" type="text" class="mt-1 block w-full" :value="old('model', $equipamento->model)" maxlength="100" required />
                        <x-input-error :messages="$errors->get('model')" class="mt-2" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="serial_number" value="Número de série" />
                        <x-text-input id="serial_number" name="serial_number" type="text" class="mt-1 block w-full" :value="old('serial_number', $equipamento->serial_number)" maxlength="100" required />
                        <x-input-error :messages="$errors->get('serial_number')" class="mt-2" />
                    </div>
                    <div>
                        @if ($estadoBloqueado)
                            <p class="block font-medium text-sm text-gray-700">Estado</p>
                            <p class="mt-2"><x-estado tipo="equipamento" :valor="$equipamento->state" /></p>
                            <p class="mt-1 text-xs text-gray-500">Muda sozinho quando o equipamento é devolvido ou a manutenção termina.</p>
                        @else
                            <x-input-label for="state" value="Estado" />
                            <x-select id="state" name="state" class="mt-1 block w-full">
                                @foreach (['disponivel', 'inativo'] as $valor)
                                    <option value="{{ $valor }}" @selected(old('state', $equipamento->state ?? 'disponivel') === $valor)>{{ \App\View\Estado::label('equipamento', $valor) }}</option>
                                @endforeach
                            </x-select>
                            <p class="mt-1 text-xs text-gray-500">Inativo: deixa de aparecer no catálogo e não pode ser reservado.</p>
                        @endif
                        <x-input-error :messages="$errors->get('state')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Descrição (opcional)" />
                    <x-textarea id="description" name="description" class="mt-1 block w-full" maxlength="1000">{{ old('description', $equipamento->description) }}</x-textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                {{-- Photos (#38): the utilizador sees them in the catalogue. The first is the cover. --}}
                @php
                    $guardadas = $equipamento->exists ? $equipamento->imagens : collect();
                    // After a validation error, keep the order and removals the admin had made
                    if (is_array(old('ordem'))) {
                        $ids = collect(old('ordem'))->filter(fn ($e) => str_starts_with($e, 'e:'))->map(fn ($e) => (int) substr($e, 2));
                        $guardadas = $ids->map(fn ($id) => $guardadas->firstWhere('image_id', $id))->filter()->values();
                    }
                    $paraJs = $guardadas->map(fn ($imagem) => ['id' => $imagem->image_id, 'url' => $imagem->url(), 'nome' => basename($imagem->path)])->values();
                @endphp
                <fieldset x-data="imagensEquipamento({ guardadas: @js($paraJs), maximo: {{ \App\Services\ImagensEquipamento::MAXIMO }} })">
                    <legend class="block font-medium text-sm text-gray-700">Imagens (opcional)</legend>
                    <p class="mt-1 text-xs text-gray-500">
                        PNG ou JPEG, até 2 MB cada, no máximo {{ \App\Services\ImagensEquipamento::MAXIMO }}.
                        A primeira é a <strong>capa</strong> no catálogo: arraste as imagens ou use as setas para mudar a ordem.
                    </p>

                    {{-- Enabled by Alpine: an empty ordem[] then means "all removed", not "no JavaScript" --}}
                    <input type="hidden" name="com_ordem" value="1" disabled x-bind:disabled="false">
                    <template x-for="chave in ordem" :key="chave">
                        <input type="hidden" name="ordem[]" :value="chave">
                    </template>

                    <ol x-cloak x-show="itens.length" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <template x-for="(item, indice) in itens" :key="item.chave">
                            <li draggable="true"
                                x-on:dragstart="arrastado = indice" x-on:dragend="arrastado = null"
                                x-on:dragover.prevent x-on:drop.prevent="largar(indice)"
                                :class="arrastado === indice ? 'opacity-50' : ''"
                                class="group relative overflow-hidden rounded-md border border-gray-200 bg-gray-50">
                                <img :src="item.url" :alt="item.nome" class="aspect-[4/3] w-full object-cover">
                                <span x-show="indice === 0" class="absolute left-2 top-2 rounded bg-indigo-600 px-2 py-0.5 text-xs font-medium text-white">Capa</span>
                                <span x-show="item.ficheiro" class="absolute right-2 top-2 rounded bg-white/90 px-2 py-0.5 text-xs text-gray-700">Nova</span>
                                <div class="flex items-center justify-between gap-1 border-t border-gray-200 bg-white px-2 py-1">
                                    <div class="flex gap-1">
                                        <button type="button" x-on:click="mover(indice, indice - 1)" :disabled="indice === 0"
                                            class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:opacity-30 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" /></svg>
                                            <span class="sr-only" x-text="'Mover ' + item.nome + ' para antes'"></span>
                                        </button>
                                        <button type="button" x-on:click="mover(indice, indice + 1)" :disabled="indice === itens.length - 1"
                                            class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:opacity-30 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                                            <span class="sr-only" x-text="'Mover ' + item.nome + ' para depois'"></span>
                                        </button>
                                    </div>
                                    <button type="button" x-on:click="remover(indice)"
                                        class="rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                        Remover<span class="sr-only" x-text="' ' + item.nome"></span>
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ol>

                    <div class="mt-3" x-show="itens.length < {{ \App\Services\ImagensEquipamento::MAXIMO }}">
                        <label for="imagens" class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus-within:ring-2 focus-within:ring-indigo-500">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                            Adicionar imagens
                            <input id="imagens" name="imagens[]" type="file" multiple accept="image/png,image/jpeg" x-ref="ficheiros" x-on:change="escolher($event)" class="sr-only">
                        </label>
                    </div>

                    <ul x-cloak x-show="avisos.length" class="mt-2 space-y-1 text-sm text-red-600">
                        <template x-for="aviso in avisos"><li x-text="aviso"></li></template>
                    </ul>
                    <x-input-error :messages="array_merge($errors->get('imagens'), $errors->get('imagens.*') ? array_merge(...array_values($errors->get('imagens.*'))) : [])" class="mt-2" />
                    @if ($errors->any())
                        <p class="mt-2 text-sm text-amber-700">Por segurança, o navegador não guarda as imagens novas depois de um erro: escolha-as outra vez.</p>
                    @endif
                </fieldset>

                <div class="flex flex-wrap gap-3">
                    <x-primary-button>{{ $editar ? 'Guardar' : 'Criar equipamento' }}</x-primary-button>
                    <x-botao-link :href="$editar ? route('catalogo.show', $equipamento) : route('catalogo.index')" estilo="secundario">Cancelar</x-botao-link>
                </div>
            </form>
        </x-cartao>
    </x-pagina>
</x-app-layout>
