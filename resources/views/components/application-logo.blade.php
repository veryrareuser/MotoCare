@props(['class' => 'h-10 w-10'])

<img
    src="{{ asset('images/logo.png') }}"
    alt="{{ config('app.name', 'MotoCare') }}"
    {{ $attributes->merge(['class' => $class.' object-contain']) }}
/>
