<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'GSM DIGITAL SOLUTIONS AI') }} — Authentic Google Review Assistance</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}">
                <x-brand-logo />
            </a>

            <nav class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-xl px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                        Sign in
                    </a>
                    @if (config('reviewflow.allow_public_registration', true))
                        <a href="{{ route('register') }}"
                           class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                            Get Started
                        </a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-3xl text-center">
            <span class="inline-flex items-center rounded-full bg-indigo-50 px-3.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-600/20">
                Multi-Business Review Platform
            </span>
            <h1 class="mt-6 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
                Turn real customer visits into authentic Google reviews.
            </h1>
            <p class="mt-5 text-lg leading-relaxed text-slate-600">
                GSM DIGITAL SOLUTIONS AI helps businesses welcome customers via QR code, assist them in expressing their genuine experience, and guide them directly to your Google review page.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                        Open Dashboard
                    </a>
                @else
                    @if (config('reviewflow.allow_public_registration', true))
                        <a href="{{ route('register') }}"
                           class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                            Create Free Account
                        </a>
                    @endif
                    <a href="{{ route('login') }}"
                       class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                        Sign in
                    </a>
                @endauth
            </div>
        </div>
    </main>
</body>
</html>
