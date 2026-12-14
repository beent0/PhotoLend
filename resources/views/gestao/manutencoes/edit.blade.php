{{-- Correct the motive or move the end of a maintenance (RF11, #35). The start never changes. --}}
<x-app-layout title="Editar manutenção">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Editar manutenção</h1>
    </x-slot>

    <x-pagina largura="max-w-3xl">
        <x-cartao>
            <dl class="mb-6 grid gap-4 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="text-gray-500">Equipamento</dt>
                    <dd class="font-medium text-gray-900">{{ $manutencao->equipamento->brand }} {{ $manutencao->equipamento->model }} · {{ $manutencao->equipamento->serial_number }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Início</dt>
                    <dd class="text-gray-900"><x-data-hora :valor="$manutencao->start_date" /></dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('gestao.manutencoes.update', $manutencao) }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <div>
                    <x-input-label for="motive" value="Motivo" />
                    <x-text-input id="motive" name="motive" type="text" class="mt-1 block w-full" :value="old('motive', $manutencao->motive)" maxlength="255" required />
                    <x-input-error :messages="$errors->get('motive')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="end_date" value="Fim (opcional)" />
                    {{-- After the start and in the future (Manutencao::updateDetails) --}}
                    <x-text-input id="end_date" name="end_date" type="datetime-local" :min="$manutencao->start_date->copy()->max(now())->addMinute()->format('Y-m-d\TH:i')" class="mt-1 block w-full sm:w-1/2" :value="old('end_date', $manutencao->end_date?->format('Y-m-d\TH:i'))" />
                    <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                    <p class="mt-2 text-sm text-gray-500">Tem de ser no futuro. Para acabar já, use «Terminar» na lista. Em branco: sem data de fim.</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-primary-button>Guardar</x-primary-button>
                    <x-botao-link :href="route('gestao.manutencoes.index')" estilo="secundario">Cancelar</x-botao-link>
                </div>
            </form>
        </x-cartao>
    </x-pagina>
</x-app-layout>
