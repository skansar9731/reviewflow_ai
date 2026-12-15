<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — Admin — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') : 'Super Admin — ' . config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-slate-50 text-slate-900 antialiased">
    @php
        $adminNav = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.dashboard')],
            ['label' => 'Businesses', 'route' => 'admin.businesses.index', 'active' => request()->routeIs('admin.businesses.index', 'admin.businesses.show', 'admin.businesses.edit')],
            ['label' => 'Customers', 'route' => 'admin.customers.index', 'active' => request()->routeIs('admin.customers.*')],
            ['label' => 'Subscriptions', 'route' => 'admin.subscriptions.index', 'active' => request()->routeIs('admin.subscriptions.*')],
            ['label' => 'Billing', 'route' => 'admin.billing.index', 'active' => request()->routeIs('admin.billing.*')],
            ['label' => 'Plans', 'route' => 'admin.plans.index', 'active' => request()->routeIs('admin.plans.*')],
            ['label' => 'Create Business', 'route' => 'admin.businesses.create', 'active' => request()->routeIs('admin.businesses.create')],
            ['label' => 'Business GST', 'route' => 'admin.settings.gst.edit', 'active' => request()->routeIs('admin.settings.gst.*')],
            ['label' => 'AI Settings', 'route' => 'admin.ai-settings.index', 'active' => request()->routeIs('admin.ai-settings.*')],
            ['label' => 'App Downloads', 'route' => 'admin.downloads.index', 'active' => request()->routeIs('admin.downloads.*')],
        ];
    @endphp

    <div class="min-h-screen lg:flex">
        {{-- Desktop Sidebar --}}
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
                @foreach ($adminNav as $item)
                    <a href="{{ route($item['route']) }}"
                       class="block rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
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
            {{-- Mobile & Tablet Sticky Header --}}
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white pt-[env(safe-area-inset-top)] lg:hidden">
                <div class="flex h-14 items-center justify-between gap-2 px-4">
                    <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2 focus:outline-none">
                        <x-brand-logo />
                    </a>
                    <button type="button"
                            id="admin-mobile-toggle"
                            aria-expanded="false"
                            aria-controls="admin-mobile-drawer"
                            aria-label="Open admin navigation drawer"
                            class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </header>

            {{-- Mobile & Tablet Slide-in Drawer --}}
            <div id="admin-mobile-drawer"
                 class="fixed inset-0 z-50 hidden lg:hidden"
                 role="dialog"
                 aria-modal="true"
                 aria-label="Super Admin menu">
                <div id="admin-mobile-overlay"
                     class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity"></div>

                <aside id="admin-mobile-panel"
                       class="relative flex h-full w-72 max-w-[85vw] flex-col bg-white shadow-2xl pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)]">
                    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-200 px-4">
                        <a href="{{ route('admin.dashboard') }}" data-admin-nav-link class="flex min-w-0 items-center gap-2">
                            <x-brand-logo />
                        </a>
                        <button type="button"
                                id="admin-mobile-close"
                                aria-label="Close admin navigation drawer"
                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="px-4 pt-3">
                        <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 ring-1 ring-violet-600/20">
                            Super Admin
                        </span>
                    </div>

                    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3" aria-label="Mobile Super Admin navigation">
                        @foreach ($adminNav as $item)
                            <a href="{{ route($item['route']) }}"
                               data-admin-nav-link
                               class="flex min-h-[44px] items-center rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="shrink-0 border-t border-slate-200 p-4">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        <div class="mt-3 flex flex-col gap-2">
                            <a href="{{ route('dashboard') }}"
                               data-admin-nav-link
                               class="flex min-h-[40px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Customer Dashboard
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="min-h-[40px] w-full rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                    Log out
                                </button>
                            </form>
                        </div>
                    </div>
                </aside>
            </div>

            <main class="mx-auto w-full min-w-0 max-w-6xl flex-1 px-4 py-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-6 lg:px-8 lg:py-8">
                <x-status-banner />
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        (function () {
            const toggle = document.getElementById('admin-mobile-toggle');
            const drawer = document.getElementById('admin-mobile-drawer');
            const overlay = document.getElementById('admin-mobile-overlay');
            const closeBtn = document.getElementById('admin-mobile-close');

            function openDrawer() {
                if (!drawer || !toggle) return;
                drawer.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            }

            function closeDrawer() {
                if (!drawer || !toggle) return;
                drawer.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('overflow-hidden');
            }

            toggle?.addEventListener('click', function () {
                if (drawer?.classList.contains('hidden')) {
                    openDrawer();
                } else {
                    closeDrawer();
                }
            });

            overlay?.addEventListener('click', closeDrawer);
            closeBtn?.addEventListener('click', closeDrawer);

            document.querySelectorAll('[data-admin-nav-link]').forEach(function (link) {
                link.addEventListener('click', closeDrawer);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
                    closeDrawer();
                }
            });
        })();
    </script>
</body>
</html>
