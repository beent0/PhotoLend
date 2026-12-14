{{-- Categories (RF13, #37). --}}
<x-app-layout title="Categorias">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Categorias</h1>
            <x-botao-link :href="route('admin.categorias.create')">Nova categoria</x-botao-link>
        </div>
    </x-slot>

    <x-pagina>
        <x-cartao sem-margem>
            @if ($categorias->isEmpty())
                <div class="p-6"><x-vazio>Ainda não há categorias.</x-vazio></div>
            @else
                <x-tabela>
                    <x-slot name="cabecalho">
                        <th scope="col">Nome</th>
                        <th scope="col">Descrição</th>
                        <th scope="col" class="text-right">Equipamentos</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </x-slot>
                    @foreach ($categorias as $categoria)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $categoria->category_name }}</td>
                            <td class="min-w-64 text-gray-600">{{ $categoria->description ?: '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('catalogo.index', ['categoria' => $categoria->category_id]) }}" class="text-indigo-600 hover:text-indigo-800">{{ $categoria->equipamentos_count }}</a>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <x-botao-link :href="route('admin.categorias.edit', $categoria)" estilo="secundario" pequeno>
                                        Editar<span class="sr-only"> {{ $categoria->category_name }}</span>
                                    </x-botao-link>
                                    @if ((int) $categoria->equipamentos_count === 0)
                                        <x-botao-acao :action="route('admin.categorias.destroy', $categoria)" method="DELETE" estilo="perigo"
                                                      confirmar="Apagar a categoria {{ $categoria->category_name }}?">
                                            Apagar<span class="sr-only"> {{ $categoria->category_name }}</span>
                                        </x-botao-acao>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-tabela>
            @endif
        </x-cartao>

        <p class="text-sm text-gray-500">Só se apagam categorias sem equipamentos, para não apagar equipamento e reservas em cascata.</p>
    </x-pagina>
</x-app-layout>
