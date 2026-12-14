{{-- Page body: same width and spacing as the header and flash messages. Forms use a narrower 'largura'. --}}
@props(['largura' => 'max-w-7xl'])

<div class="py-8">
    <div {{ $attributes->merge(['class' => $largura.' mx-auto px-4 sm:px-6 lg:px-8 space-y-6']) }}>
        {{ $slot }}
    </div>
</div>
