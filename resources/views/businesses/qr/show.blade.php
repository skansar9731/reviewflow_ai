<x-app-layout :title="'QR Code — ' . $business->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('businesses.show', $business) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to {{ $business->name }}
            </a>
            <div class="mt-2 flex items-center gap-3.5">
                @if ($business->logoUrl())
                    <img src="{{ $business->logoUrl() }}" alt="{{ $business->name }} logo"
                         class="h-12 w-12 rounded-2xl border border-slate-200 object-cover">
                @else
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-base font-bold text-indigo-700">
                        {{ strtoupper(substr($business->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">QR Code Management</h1>
                    <p class="text-sm text-slate-600">{{ $business->name }}</p>
                </div>
            </div>
        </div>

        <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-medium {{ $isLivePublicly ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' }}">
            @if (! $isBusinessActive)
                Business Inactive (QR scans return 404)
            @elseif (! $isPublicEnabled)
                Public Page Disabled (QR scans return 404)
            @else
                Active &amp; Scannable
            @endif
        </span>
    </div>

    @if (! $isLivePublicly)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <p class="font-semibold">This QR code's public destination is currently hidden.</p>
            <p class="mt-1 text-xs text-amber-800">
                @if (! $isBusinessActive)
                    Your business status is set to <strong>Inactive</strong>.
                @else
                    Your <strong>Public Review Page</strong> is disabled in settings.
                @endif
                <a href="{{ route('businesses.edit', $business) }}" class="font-semibold underline hover:text-amber-950">Update settings</a>
                to make it accessible when customers scan the QR code.
            </p>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <div class="flex flex-col items-center rounded-2xl border border-slate-200/80 bg-white p-6 text-center shadow-xs sm:p-8">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div class="qr-preview mx-auto h-64 w-64 [&>svg]:h-full [&>svg]:w-full">
                        {!! $qrSvg !!}
                    </div>
                </div>

                <p class="mt-5 text-sm font-medium text-slate-800">
                    Scan this QR code using your phone camera to open your customer feedback page.
                </p>
                <p class="mt-1.5 text-xs text-slate-500">
                    High error correction (Level H) with high-contrast printing output.
                </p>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-7">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Dynamic Destination URL</h2>
                <p class="mt-1 text-sm text-slate-600">
                    This QR code encodes your GSM DIGITAL SOLUTIONS AI public page URL. If you update your Google Review link or branding later, you do not need to reprint this QR code.
                </p>

                <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <input id="public-qr-url" type="text" readonly value="{{ $publicUrl }}"
                           aria-label="Public review URL"
                           class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 font-mono text-xs text-slate-800 focus:outline-none">
                    <button type="button"
                            id="copy-qr-url-btn"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                        <span id="copy-qr-url-label">Copy URL</span>
                    </button>
                </div>

                @if ($isLivePublicly)
                    <div class="mt-3">
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            <span>Open public page in new tab</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Download &amp; Print</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Download a print-ready file for table stands, reception desks, stickers, posters, or business cards.
                </p>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <a href="{{ route('businesses.qr.download', ['business' => $business, 'format' => 'png']) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                        Download PNG
                    </a>

                    <a href="{{ route('businesses.qr.download', ['business' => $business, 'format' => 'svg']) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                        Download SVG
                    </a>

                    <a href="{{ route('businesses.qr.print', $business) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-slate-800">
                        Print QR Card
                    </a>
                </div>
            </section>
        </div>
    </div>

    <script>
        document.getElementById('copy-qr-url-btn')?.addEventListener('click', async function () {
            const input = document.getElementById('public-qr-url');
            const label = document.getElementById('copy-qr-url-label');
            if (!input || !label) return;

            try {
                await navigator.clipboard.writeText(input.value);
                label.textContent = 'Copied!';
                setTimeout(() => { label.textContent = 'Copy URL'; }, 2000);
            } catch {
                input.select();
                document.execCommand('copy');
                label.textContent = 'Copied!';
                setTimeout(() => { label.textContent = 'Copy URL'; }, 2000);
            }
        });
    </script>
</x-app-layout>

