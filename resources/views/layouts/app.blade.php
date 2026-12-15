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
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="focus:outline-none">
                    <x-brand-logo />
                </a>
                <nav class="hidden items-center gap-1 md:flex" aria-label="Main navigation">
                    <a href="{{ route('dashboard') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('businesses.create') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('businesses.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        New Business
                    </a>
                    <a href="{{ route('subscription.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('subscription.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Subscription
                    </a>
                    <a href="{{ route('invoices.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        My Invoices
                    </a>
                    <a href="{{ route('google-reviews.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('google-reviews.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Google Reviews
                    </a>
                    <a href="{{ route('downloads.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('downloads.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        App Downloads
                    </a>
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="rounded-lg px-3 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-50">
                            Super Admin
                        </a>
                    @endif
                </nav>
            </div>

            <div class="hidden items-center gap-4 md:flex">
                <div class="text-right">
                    <p class="text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1">
                        Log out
                    </button>
                </form>
            </div>

            <button type="button"
                    id="mobile-menu-toggle"
                    aria-expanded="false"
                    aria-controls="mobile-menu"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 md:hidden">
                <span class="sr-only">Open navigation menu</span>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <div id="mobile-menu" class="hidden border-t border-slate-200 bg-white px-4 py-3 md:hidden">
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    Dashboard
                </a>
                <a href="{{ route('businesses.create') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('businesses.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    New Business
                </a>
                <a href="{{ route('subscription.index') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('subscription.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    Subscription
                </a>
                <a href="{{ route('invoices.index') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('invoices.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    My Invoices
                </a>
                <a href="{{ route('google-reviews.index') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('google-reviews.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    Google Reviews
                </a>
                <a href="{{ route('downloads.index') }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('downloads.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    App Downloads
                </a>
                @if (auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}"
                       class="block rounded-lg px-3 py-2 text-sm font-semibold text-violet-700 hover:bg-violet-50">
                        Super Admin
                    </a>
                @endif
            </div>
            <div class="mt-3 border-t border-slate-200 pt-3">
                <p class="px-3 text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                <p class="px-3 text-xs text-slate-500">{{ auth()->user()->email }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Log out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-status-banner />
        {{ $slot }}
    </main>

    <script>
        document.getElementById('mobile-menu-toggle')?.addEventListener('click', function () {
            const menu = document.getElementById('mobile-menu');
            const expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', String(!expanded));
            menu?.classList.toggle('hidden');
        });
    </script>
</body>
</html>

