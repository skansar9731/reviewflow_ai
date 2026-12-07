<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') : config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --rf-primary: {{ $primaryColor }};
            --rf-accent: {{ $accentColor }};
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col justify-between px-4 pt-5 pb-[max(2rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-10">
        <main class="mx-auto w-full max-w-lg">
            <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                <div class="h-1.5 w-full" style="background: linear-gradient(90deg, var(--rf-primary), var(--rf-accent));"></div>
                <div class="p-5 sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </main>

        <footer class="mx-auto mt-8 w-full max-w-lg text-center">
            <p class="text-xs text-slate-400">
                Powered by <span class="font-semibold text-slate-500">GSM DIGITAL SOLUTIONS</span>
            </p>
        </footer>
    </div>
</body>
</html>
