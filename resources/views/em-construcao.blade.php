{{-- Temporary page for routes whose issue is not done yet (see routes/web.php). --}}
<x-app-layout :title="$title">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $title }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <p class="p-6 text-gray-700">
                    Esta página ainda está em construção.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
