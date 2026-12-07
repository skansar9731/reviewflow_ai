@props(['size' => 'md'])

@php
    $imgClasses = $size === 'lg' ? 'h-10 w-auto' : 'h-8 w-auto';
    $textClasses = $size === 'lg' ? 'text-lg sm:text-xl' : 'text-sm sm:text-base';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    @if (file_exists(public_path('images/gsm-logo.png')))
        <img src="{{ asset('images/gsm-logo.png') }}"
             alt="GSM DIGITAL SOLUTIONS"
             class="{{ $imgClasses }} shrink-0 object-contain">
    @endif
    <span class="{{ $textClasses }} font-bold tracking-tight text-slate-900">
        GSM DIGITAL SOLUTIONS <span class="text-indigo-600">AI</span>
    </span>
</span>
