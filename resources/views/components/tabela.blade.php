{{-- Table that scrolls sideways on small screens (RNF03). --}}
<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-gray-200 text-sm [&_th]:px-4 [&_th]:py-3 [&_td]:px-4 [&_td]:py-3 [&_td]:align-top']) }}>
        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
            <tr>{{ $cabecalho }}</tr>
        </thead>
        <tbody class="divide-y divide-gray-100 bg-white text-gray-700">
            {{ $slot }}
        </tbody>
    </table>
</div>
