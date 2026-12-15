<x-admin-layout :title="$business->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.businesses.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to Businesses
            </a>
            <div class="mt-2 flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $business->name }}</h1>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' }}">
                    {{ ucfirst($business->status) }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600">{{ $business->category ?? 'Uncategorized' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('businesses.qr.show', $business) }}"
               class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                QR Management
            </a>
            <a href="{{ route('businesses.show', $business) }}"
               class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Customer View
            </a>
            <a href="{{ route('admin.businesses.edit', $business) }}"
               class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                Edit Business
            </a>
            <form method="POST" action="{{ route('admin.businesses.status', $business) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                    {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
        </div>
    </div>

    @if (session('setup_link'))
        <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-5 text-sm text-indigo-950">
            <p class="font-semibold">Manual Customer Setup Required (Email Auto-Send Not Configured)</p>
            <p class="mt-1 text-xs text-indigo-800">
                Share this one-time password setup link securely with <strong>{{ $business->owner?->email }}</strong> so they can set their own password and log in:
            </p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <input id="customer-setup-link" type="text" readonly value="{{ session('setup_link') }}"
                       class="block w-full rounded-xl border border-indigo-200 bg-white px-3 py-2 font-mono text-xs text-slate-800">
                <button type="button" id="copy-setup-link-btn"
                        class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    Copy Setup Link
                </button>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Customer Account</h2>
            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Customer Name</dt>
                    <dd class="min-w-0 font-medium text-slate-900 sm:text-right">{{ $business->owner?->name }}</dd>
                </div>
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Customer Email</dt>
                    <dd class="min-w-0 break-all font-medium text-slate-900 sm:text-right">{{ $business->owner?->email }}</dd>
                </div>
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Created Date</dt>
                    <dd class="text-slate-700 sm:text-right">{{ $business->created_at?->format('M d, Y H:i') }}</dd>
                </div>
            </dl>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Business Profile</h2>
            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Slug</dt>
                    <dd class="min-w-0 break-all sm:text-right"><code>{{ $business->slug }}</code></dd>
                </div>
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Public Review URL</dt>
                    <dd class="min-w-0 break-all sm:text-right">
                        <a href="{{ route('public.review.show', $business->slug) }}" target="_blank" rel="noopener noreferrer"
                           class="font-medium text-indigo-600 hover:text-indigo-700">
                            {{ route('public.review.show', $business->slug) }}
                        </a>
                    </dd>
                </div>
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="shrink-0 text-slate-500">Google Review URL</dt>
                    <dd class="min-w-0 break-all sm:text-right">
                        @if ($business->google_review_url)
                            <a href="{{ $business->google_review_url }}" target="_blank" rel="noopener noreferrer"
                               class="font-medium text-indigo-600 hover:text-indigo-700">
                                {{ $business->google_review_url }}
                            </a>
                        @else
                            <span class="text-amber-700">Not configured</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <div class="mt-6 min-w-0">
        <x-funnel-analytics-panel
            :analytics="$analytics"
            :filter-route="route('admin.businesses.show', $business)"
            title="Business Funnel Analytics"
        />
    </div>

    <script>
        document.getElementById('copy-setup-link-btn')?.addEventListener('click', async function () {
            const input = document.getElementById('customer-setup-link');
            if (!input) return;
            try {
                await navigator.clipboard.writeText(input.value);
                this.textContent = 'Copied!';
                setTimeout(() => { this.textContent = 'Copy Setup Link'; }, 2000);
            } catch {
                input.select();
                document.execCommand('copy');
            }
        });
    </script>
</x-admin-layout>

