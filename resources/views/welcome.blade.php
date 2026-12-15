<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'PhotoLend') }} · Partilha de equipamento de fotografia e vídeo</title>
        <meta name="description" content="Reserve câmaras, objetivas, iluminação e som, e acompanhe os seus empréstimos.">

        <link rel="preconnect" href="https://fonts.bunny.net">
        {{-- Figtree like the rest of the site; Archivo only for the headings of this page --}}
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|archivo:600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-gray-900">
        {{-- Home page (#26). Data from HomeController. Colours: black, white and one red accent. --}}

        <header class="border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2">
                    <x-application-logo class="block h-7 w-auto text-gray-900" />
                    <span class="font-['Archivo'] font-bold text-lg">{{ config('app.name', 'PhotoLend') }}</span>
                </a>

                <nav aria-label="Conta" class="flex items-center gap-2 sm:gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2">Ir para o painel</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-600">Entrar</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2">Criar conta</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main id="conteudo">
            {{-- Top: dark band with a photo from the catalogue on the right, fading into the dark behind the text --}}
            <section class="relative isolate overflow-hidden bg-gray-950 text-white">
                @if ($destaque)
                    <div class="absolute inset-y-0 right-0 -z-10 w-full lg:w-3/5">
                        <x-capa-equipamento :equipamento="$destaque" class="h-full w-full bg-gray-900" />
                        {{-- Darkens the photo towards the text so the text stays readable --}}
                        <div class="absolute inset-0 bg-gray-950/70 lg:bg-transparent lg:bg-gradient-to-r lg:from-gray-950 lg:via-gray-950/40 lg:to-transparent"></div>
                    </div>
                @endif

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 sm:py-28 lg:py-36">
                    <div class="max-w-xl">
                        <h1 class="font-['Archivo'] text-4xl sm:text-5xl font-bold leading-[1.05] tracking-tight">
                            Câmaras, objetivas, luz e som para os seus projetos.
                        </h1>
                        <p class="mt-6 text-lg text-gray-300">
                            Veja o que está livre nas suas datas e faça o pedido de reserva. Depois de aprovado, é só levantar o material e devolvê-lo no fim.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('catalogo.index') }}" class="rounded-md bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-gray-950">Ver o catálogo</a>
                                @can('reservar')
                                    <a href="{{ route('reservas.index') }}" class="rounded-md border border-white/40 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-gray-950">As minhas reservas</a>
                                @endcan
                            @else
                                <a href="{{ route('register') }}" class="rounded-md bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-gray-950">Criar conta</a>
                                <a href="{{ route('login') }}" class="rounded-md border border-white/40 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-gray-950">Já tenho conta</a>
                            @endauth
                        </div>
                    </div>
                </div>

                @if ($destaque)
                    <p class="absolute bottom-4 right-4 rounded-md bg-white/95 px-3 py-2 text-sm text-gray-900 shadow">
                        <span class="font-semibold">{{ $destaque->brand }} {{ $destaque->model }}</span>
                        <span class="text-gray-500">· disponível</span>
                    </p>
                @endif
            </section>

            {{-- The catalogue by category --}}
            @if ($categorias)
                <section class="border-t border-gray-200" aria-labelledby="catalogo">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
                        <h2 id="catalogo" class="font-['Archivo'] text-3xl font-bold tracking-tight">O catálogo</h2>
                        <ul class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-4">
                            @foreach ($categorias as $linha)
                                <li>
                                    {{-- The catalogue needs a session: a guest logs in first and then comes back to this filter --}}
                                    <a href="{{ route('catalogo.index', ['categoria' => $linha['categoria']->category_id]) }}" class="group block focus:outline-none focus:ring-2 focus:ring-red-600 rounded-lg">
                                        <div class="aspect-[4/3] overflow-hidden rounded-lg bg-gray-100">
                                            @if ($linha['exemplo'])
                                                <x-capa-equipamento :equipamento="$linha['exemplo']" class="h-full w-full transition duration-300 group-hover:scale-105" />
                                            @endif
                                        </div>
                                        <p class="mt-3 font-semibold group-hover:text-red-600">{{ $linha['categoria']->category_name }}</p>
                                        <p class="text-sm text-gray-500">{{ $linha['total'] }} {{ $linha['total'] === 1 ? 'equipamento' : 'equipamentos' }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            {{-- How a reservation goes, on a dark band --}}
            <section class="bg-gray-950 text-white" aria-labelledby="como-funciona">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
                    <h2 id="como-funciona" class="font-['Archivo'] text-3xl font-bold tracking-tight">Como funciona uma reserva</h2>
                    <ol class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            ['Escolha', 'Pesquise por nome, marca ou categoria e veja o que está livre nas suas datas.'],
                            ['Faça o pedido de reserva', 'Escolha um ou mais equipamentos e o período. O pedido fica pendente até a gestão o aprovar.'],
                            ['Levante', 'Com a reserva aprovada, levante o material no início do período.'],
                            ['Devolva', 'Devolva até ao fim do período. O histórico fica no seu painel.'],
                        ] as [$titulo, $texto])
                            <li class="border-t border-gray-700 pt-5">
                                <span class="block h-2.5 w-2.5 rounded-full bg-red-600" aria-hidden="true"></span>
                                <h3 class="mt-4 font-semibold text-lg">{{ $titulo }}</h3>
                                <p class="mt-2 text-gray-400">{{ $texto }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </main>

        <footer class="bg-gray-950 text-gray-400">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-wrap items-center justify-between gap-4 text-sm">
                <span class="flex items-center gap-2 text-white">
                    <x-application-logo class="h-5 w-5" />
                    <span class="font-['Archivo'] font-bold">{{ config('app.name', 'PhotoLend') }}</span>
                </span>
                <span>Universidade dos Açores · Programação Web 2026/2027</span>
            </div>
        </footer>
    </body>
</html>
