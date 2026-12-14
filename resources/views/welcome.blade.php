<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'PhotoLend') }} · Partilha de equipamento de fotografia e vídeo</title>
        <meta name="description" content="Reserve câmaras, objetivas, iluminação e som, e acompanhe os seus empréstimos.">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-100">
        <div class="min-h-screen flex flex-col">
            {{-- Home page (#26): what PhotoLend is and how to start. --}}
            <header class="bg-white border-b border-gray-100">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 text-gray-800">
                        <x-application-logo class="block h-8 w-auto text-indigo-600" />
                        <span class="font-semibold text-lg">{{ config('app.name', 'PhotoLend') }}</span>
                    </a>

                    <nav aria-label="Conta" class="flex items-center gap-2 sm:gap-3">
                        @auth
                            <x-botao-link :href="route('dashboard')">Ir para o painel</x-botao-link>
                        @else
                            <a href="{{ route('login') }}" class="px-3 py-2 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">Entrar</a>
                            @if (Route::has('register'))
                                <x-botao-link :href="route('register')">Criar conta</x-botao-link>
                            @endif
                        @endauth
                    </nav>
                </div>
            </header>

            <main id="conteudo" class="flex-1">
                <section class="bg-white">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 grid gap-12 lg:grid-cols-2 lg:items-center">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Fotografia e vídeo</p>
                            <h1 class="mt-3 text-4xl sm:text-5xl font-semibold tracking-tight text-gray-900">
                                O equipamento de que precisa, quando precisa.
                            </h1>
                            <p class="mt-6 text-lg text-gray-600">
                                Consulte o catálogo, veja o que está livre nas datas do seu projeto e reserve câmaras, objetivas, iluminação e som. A equipa de gestão aprova o pedido e regista o levantamento e a devolução.
                            </p>
                            <div class="mt-8 flex flex-wrap gap-3">
                                @auth
                                    <x-botao-link :href="route('catalogo.index')">Ver o catálogo</x-botao-link>
                                    @if (auth()->user()->hasRole(\App\Enums\Role::Utilizador))
                                        <x-botao-link :href="route('reservas.index')" estilo="secundario">As minhas reservas</x-botao-link>
                                    @endif
                                @else
                                    <x-botao-link :href="route('register')">Criar conta</x-botao-link>
                                    <x-botao-link :href="route('login')" estilo="secundario">Já tenho conta</x-botao-link>
                                @endauth
                            </div>
                        </div>

                        <ol class="grid gap-4 sm:grid-cols-2" aria-label="Como funciona">
                            @foreach ([
                                ['1', 'Escolha', 'Pesquise por nome, marca ou categoria e verifique a disponibilidade para as suas datas.'],
                                ['2', 'Reserve', 'Escolha um ou mais equipamentos e o período. O pedido fica pendente.'],
                                ['3', 'Levante', 'Depois de aprovada, levante o material no início do período.'],
                                ['4', 'Devolva', 'Devolva até ao fim do período. O histórico fica sempre disponível.'],
                            ] as [$numero, $titulo, $texto])
                                <li class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white" aria-hidden="true">{{ $numero }}</span>
                                    <h2 class="mt-3 font-semibold text-gray-900">{{ $titulo }}</h2>
                                    <p class="mt-1 text-sm text-gray-600">{{ $texto }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>

                <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16" aria-labelledby="para-quem">
                    <h2 id="para-quem" class="text-2xl font-semibold text-gray-900">Para quem é</h2>
                    <div class="mt-8 grid gap-6 md:grid-cols-3">
                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-gray-900">Utilizadores</h3>
                            <p class="mt-2 text-sm text-gray-600">Reservam equipamento, cancelam pedidos ainda não levantados e acompanham empréstimos e devoluções no painel.</p>
                        </div>
                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-gray-900">Gestores</h3>
                            <p class="mt-2 text-sm text-gray-600">Aprovam ou recusam reservas, registam levantamentos, devoluções e manutenções, e veem os atrasos.</p>
                        </div>
                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-gray-900">Administradores</h3>
                            <p class="mt-2 text-sm text-gray-600">Gerem as categorias, o equipamento e os utilizadores da plataforma.</p>
                        </div>
                    </div>
                </section>
            </main>

            <footer class="bg-white border-t border-gray-100">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-sm text-gray-500">
                    PhotoLend · Partilha de equipamento de fotografia e vídeo
                </div>
            </footer>
        </div>
    </body>
</html>
