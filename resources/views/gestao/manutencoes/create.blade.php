{{-- Schedule a maintenance (RF11, #35). Equipamento::startMaintenance() checks the period. --}}
<x-app-layout title="Nova manutenção">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Nova manutenção</h1>
    </x-slot>

    <x-pagina largura="max-w-3xl">
        <x-cartao>
            <form method="POST" action="{{ route('gestao.manutencoes.store') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="equipment_id" value="Equipamento" />
                    <x-select id="equipment_id" name="equipment_id" class="mt-1 block w-full" required>
                        <option value="">Escolha o equipamento</option>
                        @foreach ($equipamentos as $equipamento)
                            <option value="{{ $equipamento->equipment_id }}" @selected((string) old('equipment_id', $escolhido) === (string) $equipamento->equipment_id)>
                                {{ $equipamento->brand }} {{ $equipamento->model }} · {{ $equipamento->serial_number }} ({{ \App\View\Estado::label('equipamento', $equipamento->state) }})
                            </option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('equipment_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="motive" value="Motivo" />
                    <x-text-input id="motive" name="motive" type="text" class="mt-1 block w-full" :value="old('motive')" maxlength="255" required />
                    <x-input-error :messages="$errors->get('motive')" class="mt-2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="start_date" value="Início" />
                        <x-text-input id="start_date" name="start_date" type="datetime-local" class="mt-1 block w-full" :value="old('start_date', now()->format('Y-m-d\TH:i'))" required />
                        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="end_date" value="Fim (opcional)" />
                        <x-text-input id="end_date" name="end_date" type="datetime-local" data-depois-de="start_date" class="mt-1 block w-full" :value="old('end_date')" />
                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                    </div>
                </div>

                <p class="text-sm text-gray-500">
                    Sem data de fim, o equipamento fica indisponível até a manutenção ser terminada. Se começar agora, o equipamento passa logo a «Em manutenção».
                    Não é possível marcar manutenções sobre reservas aprovadas.
                </p>

                <div class="flex flex-wrap gap-3">
                    <x-primary-button>Registar manutenção</x-primary-button>
                    <x-botao-link :href="route('gestao.manutencoes.index')" estilo="secundario">Cancelar</x-botao-link>
                </div>
            </form>
        </x-cartao>
    </x-pagina>
</x-app-layout>
