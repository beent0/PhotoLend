{{--
    Toasts (resources/js/toasts.js): the success message after an action, in the corner, closing
    on its own. Controllers set it with ->with('success', '...'). Without JavaScript it is shown
    as a banner at the top of the page instead.
--}}
<div x-data aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-3 p-4 sm:items-end sm:p-6">
    <template x-for="toast in $store.toasts.lista" :key="toast.id">
        <div role="status"
            x-on:mouseenter="$store.toasts.pausar(toast.id)" x-on:mouseleave="$store.toasts.retomar(toast.id)"
            x-on:focusin="$store.toasts.pausar(toast.id)" x-on:focusout="$store.toasts.retomar(toast.id)"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border border-green-200 bg-white p-4 shadow-lg ring-1 ring-black/5">
            <svg class="h-5 w-5 shrink-0 text-green-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.86-9.86a.75.75 0 0 0-1.22-.88l-3.24 4.5-1.6-1.6a.75.75 0 1 0-1.06 1.06l2.22 2.22a.75.75 0 0 0 1.14-.09l3.76-5.21Z" clip-rule="evenodd" /></svg>
            <p class="flex-1 text-sm font-medium text-gray-900" x-text="toast.texto"></p>
            <button type="button" x-on:click="$store.toasts.fechar(toast.id)" class="-m-1 rounded p-1 text-gray-400 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>
                <span class="sr-only">Fechar</span>
            </button>
        </div>
    </template>
</div>

@if (session('success'))
    <div x-data x-init="$store.toasts.mostrar(@js(session('success')))"></div>
@endif
