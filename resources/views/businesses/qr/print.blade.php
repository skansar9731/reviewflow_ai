<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print QR Standee — {{ $business->name }} — {{ config('app.name', 'GSM DIGITAL SOLUTIONS AI') }}</title>
    <x-pwa-head />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            @page {
                size: auto;
                margin: 10mm;
            }

            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                box-shadow: none !important;
                border-color: #cbd5e1 !important;
                margin: 0 auto !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div class="no-print border-b border-slate-200 bg-white px-4 py-3">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-3">
            <a href="{{ route('businesses.qr.show', $business) }}"
               class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to QR Management
            </a>
            <button type="button"
                    onclick="window.print()"
                    class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                Print QR Standee / Card
            </button>
        </div>
    </div>

    <main class="flex min-h-[calc(100vh-56px)] items-center justify-center px-3 py-6 sm:px-6 sm:py-10 print:min-h-0 print:p-0">
        <section class="print-sheet w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white text-center shadow-sm">
            <div class="h-2 w-full bg-gradient-to-r from-indigo-600 to-violet-600"></div>

            <div class="p-6 sm:p-10">
                @if ($business->logoUrl())
                    <img src="{{ $business->logoUrl() }}"
                         alt="{{ $business->name }} logo"
                         class="mx-auto h-16 w-16 rounded-2xl border border-slate-200 object-cover sm:h-20 sm:w-20">
                @else
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-900 text-lg font-bold text-white sm:h-20 sm:w-20 sm:text-xl">
                        {{ strtoupper(substr($business->name, 0, 2)) }}
                    </div>
                @endif

                <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    {{ $business->name }}
                </h1>

                @if ($business->category)
                    <p class="mt-1 text-xs font-medium text-slate-500">{{ $business->category }}</p>
                @endif

                <div class="mt-5 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-semibold text-slate-700">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span>Google Review</span>
                </div>

                <p class="mt-4 text-sm font-bold tracking-wide text-indigo-700 uppercase sm:text-base">
                    SCAN TO SHARE YOUR EXPERIENCE
                </p>

                <div class="mx-auto mt-4 w-full max-w-[260px] rounded-2xl border-2 border-slate-900/10 bg-white p-4">
                    <div class="mx-auto aspect-square w-full max-w-[224px] [&>svg]:h-full [&>svg]:w-full">
                        {!! $qrSvg !!}
                    </div>
                </div>

                <p class="mt-4 text-xs font-medium text-slate-600 sm:text-sm">
                    Open your phone camera, scan the code, and share your genuine feedback on Google.
                </p>

                <div class="mt-6 border-t border-slate-100 pt-4">
                    @if (file_exists(public_path('images/gsm-logo.png')))
                        <img src="{{ asset('images/gsm-logo.png') }}"
                             alt="GSM DIGITAL SOLUTIONS"
                             class="mx-auto mb-2 h-8 w-auto object-contain">
                    @endif
                    <p class="text-xs font-semibold tracking-wide text-slate-600">
                        Powered by GSM DIGITAL SOLUTIONS
                    </p>
                    <p class="mt-1 break-all font-mono text-[10px] text-slate-400">{{ $publicUrl }}</p>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
