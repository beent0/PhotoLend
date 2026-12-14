{{-- Users and their roles (RF15, #39). --}}
<x-app-layout title="Utilizadores">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Utilizadores</h1>
    </x-slot>

    <x-pagina>
        @if ($errors->has('role'))
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first('role') }}
            </div>
        @endif

        <x-cartao>
            {{-- Results update as you type or choose (filtrosAoVivo); without JavaScript the button submits the form. --}}
            <form method="GET" action="{{ route('admin.utilizadores.index') }}" class="grid gap-4 sm:grid-cols-3 sm:items-end" role="search"
                x-data="filtrosAoVivo" x-on:input="alterado($event)" x-on:submit.prevent="atualizar()">
                <div>
                    <x-input-label for="search" value="Pesquisar" />
                    <div class="relative mt-1">
                        <x-text-input id="search" name="search" type="search" class="block w-full pr-10" :value="request('search')" placeholder="Nome de utilizador ou email" autocomplete="off" />
                        <x-botao-limpar campo="search" rotulo="a pesquisa" />
                    </div>
                </div>
                <div>
                    <x-input-label for="papel" value="Papel" />
                    <div class="relative mt-1">
                        <x-select id="papel" name="papel" class="block w-full pr-16">
                            <option value="">Todos</option>
                            @foreach ($papeis as $valor => $rotulo)
                                <option value="{{ $valor }}" @selected(request('papel') === $valor)>{{ $rotulo }}</option>
                            @endforeach
                        </x-select>
                        <x-botao-limpar campo="papel" rotulo="o papel" direita="right-7" />
                    </div>
                    <x-input-error :messages="$errors->get('papel')" class="mt-2" />
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <noscript><x-primary-button>Filtrar</x-primary-button></noscript>
                    <x-botao-link :href="route('admin.utilizadores.index')" estilo="secundario" x-on:click.prevent="limparTudo()">Limpar tudo</x-botao-link>
                    <span x-cloak x-show="aCarregar" role="status" class="text-sm text-gray-500">A procurar…</span>
                </div>
            </form>
        </x-cartao>

        {{-- Only this part is sent back to the live filters (fragment "resultados"). --}}
        @fragment('resultados')
        <div id="resultados" class="space-y-6" aria-live="polite">
        <x-cartao sem-margem>
            @if ($utilizadores->isEmpty())
                <div class="p-6"><x-vazio>Nenhum utilizador corresponde aos filtros.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Utilizador</th>
                        <th scope="col">Registado em</th>
                        <th scope="col" class="text-right">Reservas</th>
                        <th scope="col">Papel</th>
                    </x-slot>
                    @foreach ($utilizadores as $utilizador)
                        @php($eu = $utilizador->is(auth()->user()))
                        <tr>
                            <td>
                                <span class="font-medium text-gray-900">{{ $utilizador->username }}</span>
                                @if ($eu)
                                    <span class="text-xs text-gray-500">(a sua conta)</span>
                                @endif
                                <p class="text-xs text-gray-500">{{ $utilizador->email }}</p>
                            </td>
                            <td><x-data-hora :valor="$utilizador->created_at" /></td>
                            <td class="text-right">{{ $utilizador->reservas_count }}</td>
                            <td>
                                @if ($eu)
                                    {{-- Um administrador não tira o papel a si próprio (UpdateUserRequest) --}}
                                    <x-estado tipo="papel" :valor="$utilizador->role->value" />
                                @else
                                    <form method="POST" action="{{ route('admin.utilizadores.update', $utilizador) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="role_{{ $utilizador->user_id }}" class="sr-only">Papel de {{ $utilizador->username }}</label>
                                        <x-select id="role_{{ $utilizador->user_id }}" name="role" class="py-1.5 text-sm">
                                            @foreach ($papeis as $valor => $rotulo)
                                                <option value="{{ $valor }}" @selected($utilizador->role->value === $valor)>{{ $rotulo }}</option>
                                            @endforeach
                                        </x-select>
                                        <x-botao-secundario-submit>Alterar<span class="sr-only"> papel de {{ $utilizador->username }}</span></x-botao-secundario-submit>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        {{ $utilizadores->links() }}
        </div>
        @endfragment

        <p class="text-sm text-gray-500">O gestor aprova reservas e regista levantamentos, devoluções e manutenções. O administrador faz o mesmo e ainda gere categorias, equipamento e utilizadores.</p>
    </x-pagina>
</x-app-layout>
