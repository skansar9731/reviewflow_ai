<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — Admin — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') : 'Super Admin — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex">
            <div class="flex h-16 items-center border-b border-slate-200 px-5">
                <a href="{{ route('admin.dashboard') }}" class="focus:outline-none">
                    <x-brand-logo />
                </a>
            </div>

            <div class="px-4 pt-4">
                <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 ring-1 ring-violet-600/20">
                    Super Admin
                </span>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Super Admin navigation">
                <a href="{{ route('admin.dashboard') }}"
                   class="block rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Dashboard
                </a>
                <a href="{{ route('admin.businesses.index') }}"
                   class="block rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.businesses.index', 'admin.businesses.show', 'admin.businesses.edit') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Businesses
                </a>
                <a href="{{ route('admin.customers.index') }}"
                   class="block rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.customers.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Customers
                </a>
                <a href="{{ route('admin.businesses.create') }}"
                   class="block rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.businesses.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Create Business
                </a>
            </nav>

            <div class="border-t border-slate-200 p-4">
                <p class="truncate text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                <div class="mt-3 flex flex-col gap-2">
                    <a href="{{ route('dashboard') }}"
                       class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-center text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Customer Dashboard
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white lg:hidden">
                <div class="flex h-14 items-center justify-between px-4">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                        <x-brand-logo />
                    </a>
                    <button type="button"
                            id="admin-mobile-toggle"
                            aria-expanded="false"
                            aria-controls="admin-mobile-menu"
                            class="rounded-lg p-2 text-slate-600 hover:bg-slate-100">
                        <span class="sr-only">Open admin menu</span>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

                <div id="admin-mobile-menu" class="hidden border-t border-slate-200 bg-white px-4 py-3">
                    <nav class="space-y-1">
                        <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700' }}">Dashboard</a>
                        <a href="{{ route('admin.businesses.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.businesses.index', 'admin.businesses.show', 'admin.businesses.edit') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700' }}">Businesses</a>
                        <a href="{{ route('admin.customers.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.customers.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700' }}">Customers</a>
                        <a href="{{ route('admin.businesses.create') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.businesses.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700' }}">Create Business</a>
                        <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700">Customer Dashboard</a>
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3 border-t border-slate-100 pt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-slate-900 px-3 py-2 text-left text-sm font-semibold text-white">
                            Log out
                        </button>
                    </form>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <x-status-banner />
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        document.getElementById('admin-mobile-toggle')?.addEventListener('click', function () {
            const menu = document.getElementById('admin-mobile-menu');
            const expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', String(!expanded));
            menu?.classList.toggle('hidden');
        });
    </script>
</body>
</html>

