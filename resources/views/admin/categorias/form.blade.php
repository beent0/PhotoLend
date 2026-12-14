{{-- Create or edit a category (RF13, #37). Same rules as the API (StoreCategoriaRequest / UpdateCategoriaRequest). --}}
@php($editar = $categoria->exists)

<x-app-layout :title="$editar ? 'Editar categoria' : 'Nova categoria'">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ $editar ? 'Editar categoria' : 'Nova categoria' }}</h1>
    </x-slot>

    <x-pagina largura="max-w-3xl">
        <x-cartao>
            <form method="POST" action="{{ $editar ? route('admin.categorias.update', $categoria) : route('admin.categorias.store') }}" class="space-y-5">
                @csrf
                @if ($editar)
                    @method('PUT')
                @endif

                <div>
                    <x-input-label for="category_name" value="Nome" />
                    <x-text-input id="category_name" name="category_name" type="text" class="mt-1 block w-full" :value="old('category_name', $categoria->category_name)" maxlength="100" required autofocus />
                    <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="description" value="Descrição (opcional)" />
                    <x-textarea id="description" name="description" class="mt-1 block w-full" maxlength="1000">{{ old('description', $categoria->description) }}</x-textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-primary-button>{{ $editar ? 'Guardar' : 'Criar categoria' }}</x-primary-button>
                    <x-botao-link :href="route('admin.categorias.index')" estilo="secundario">Cancelar</x-botao-link>
                </div>
            </form>
        </x-cartao>
    </x-pagina>
</x-app-layout>
