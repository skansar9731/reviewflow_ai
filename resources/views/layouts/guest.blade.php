<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') : config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
        <a href="{{ route('home') }}" class="mb-8 focus:outline-none">
            <x-brand-logo size="lg" />
        </a>

        <main class="w-full max-w-md rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            <x-status-banner />
            {{ $slot }}
        </main>

        <p class="mt-8 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} {{ config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}. Authentic customer reviews, simplified.
        </p>
    </div>
</body>
</html>

