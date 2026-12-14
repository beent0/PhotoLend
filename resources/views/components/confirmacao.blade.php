{{-- Confirmation dialog for the whole app (resources/js/confirmacao.js), in place of the browser's confirm(). --}}
<div x-data x-cloak x-show="$store.confirmacao.aberta"
     x-effect="if ($store.confirmacao.aberta) $nextTick(() => $refs.voltar.focus())"
     x-on:keydown.escape.window="$store.confirmacao.aberta && $store.confirmacao.cancelar()"
     class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
     role="alertdialog" aria-modal="true" aria-labelledby="confirmacao-mensagem">
    <div x-show="$store.confirmacao.aberta" x-transition.opacity
         class="fixed inset-0 bg-gray-900/50" x-on:click="$store.confirmacao.cancelar()" aria-hidden="true"></div>

    {{-- Tab stays inside the dialog: it only has two buttons --}}
    <div x-show="$store.confirmacao.aberta"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         x-on:keydown.tab.prevent="(document.activeElement === $refs.voltar ? $refs.confirmar : $refs.voltar).focus()"
         class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
        <div class="flex items-start gap-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                 :class="$store.confirmacao.perigo ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600'">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                </svg>
            </div>
            <p id="confirmacao-mensagem" class="pt-2 text-base font-medium text-gray-900" x-text="$store.confirmacao.mensagem"></p>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-button x-ref="voltar" x-on:click="$store.confirmacao.cancelar()" class="justify-center">Voltar</x-secondary-button>
            <button type="button" x-ref="confirmar" x-on:click="$store.confirmacao.confirmar()" x-text="$store.confirmacao.botao"
                    class="inline-flex items-center justify-center rounded-md border border-transparent px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white focus:outline-none focus:ring-2 focus:ring-offset-2 transition ease-in-out duration-150"
                    :class="$store.confirmacao.perigo ? 'bg-red-600 hover:bg-red-500 focus:ring-red-500' : 'bg-gray-800 hover:bg-gray-700 focus:ring-indigo-500'"></button>
        </div>
    </div>
</div>
