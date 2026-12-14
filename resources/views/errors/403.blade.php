{{--
    Shown when a Gate (can: middleware, Gate::authorize, Gate::allowIf) or abort(403) refuses a page.
    Logged-in users keep the normal layout and menu; anyone else gets the guest layout.
--}}
<x-dynamic-component :component="auth()->check() ? 'app-layout' : 'guest-layout'" title="Sem acesso">
    <div class="py-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-center">
                <p class="text-sm font-semibold text-indigo-600">403</p>
                <h1 class="mt-2 text-xl font-semibold text-gray-900">Sem acesso</h1>
                <p class="mt-2 text-gray-600">
                    {{ $exception->getMessage() ?: 'Não tem permissão para aceder a esta página.' }}
                </p>

                @auth
                    <a href="{{ route('dashboard') }}" class="mt-6 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Voltar ao painel
                    </a>
                @endauth
            </div>
        </div>
    </div>
</x-dynamic-component>
