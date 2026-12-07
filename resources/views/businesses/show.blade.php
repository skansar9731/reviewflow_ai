<x-app-layout :title="$business->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('dashboard') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to Dashboard
            </a>
            <div class="mt-2 flex items-center gap-3.5">
                @if ($business->logoUrl())
                    <img src="{{ $business->logoUrl() }}" alt="{{ $business->name }} logo"
                         class="h-14 w-14 rounded-2xl border border-slate-200 object-cover">
                @else
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-lg font-bold text-indigo-700">
                        {{ strtoupper(substr($business->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $business->name }}</h1>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $business->status === \App\Models\Business::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20' }}">
                            {{ ucfirst($business->status) }}
                        </span>
                    </div>
                    <p class="text-sm text-slate-600">{{ $business->category ?? 'Uncategorized' }}</p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('businesses.qr.show', $business) }}"
               class="inline-flex items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100">
                Manage QR Code
            </a>
            @can('update', $business)
                <a href="{{ route('businesses.edit', $business) }}"
                   class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    Edit Profile &amp; Settings
                </a>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Business Details</h2>
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Slug</dt>
                        <dd class="mt-1 sm:col-span-2 sm:mt-0">
                            <code class="rounded bg-slate-100 px-2 py-0.5 text-slate-800">{{ $business->slug }}</code>
                        </dd>
                    </div>
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Description</dt>
                        <dd class="mt-1 text-slate-700 sm:col-span-2 sm:mt-0">
                            {{ $business->description ?: 'No description provided.' }}
                        </dd>
                    </div>
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Website</dt>
                        <dd class="mt-1 sm:col-span-2 sm:mt-0">
                            @if ($business->website)
                                <a href="{{ $business->website }}" target="_blank" rel="noopener noreferrer"
                                   class="font-medium text-indigo-600 hover:text-indigo-700">
                                    {{ $business->website }}
                                </a>
                            @else
                                <span class="text-slate-400">Not configured</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Google Review URL</dt>
                        <dd class="mt-1 break-all sm:col-span-2 sm:mt-0">
                            @if ($business->google_review_url)
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <a href="{{ $business->google_review_url }}" target="_blank" rel="noopener noreferrer"
                                       class="font-medium text-indigo-600 hover:text-indigo-700">
                                        {{ $business->google_review_url }}
                                    </a>
                                    <a href="{{ $business->google_review_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex w-fit shrink-0 items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Test Link &rarr;
                                    </a>
                                </div>
                            @else
                                <span class="text-amber-700">Configuration incomplete — add your HTTPS Google Review URL in Edit Profile so customers can open Google Reviews.</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            @php
                $isPublicEnabled = $business->setting?->is_public_page_enabled ?? true;
                $isBusinessActive = $business->status === \App\Models\Business::STATUS_ACTIVE;
                $isLivePublicly = $isBusinessActive && $isPublicEnabled;
                $publicUrl = route('public.review.show', $business->slug);
            @endphp

            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Public Review Page</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Share this dynamic URL with customers or link it to your QR code.
                        </p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isLivePublicly ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' }}">
                        @if (! $isBusinessActive)
                            Business Inactive
                        @elseif (! $isPublicEnabled)
                            Public Page Disabled
                        @else
                            Live &amp; Public
                        @endif
                    </span>
                </div>

                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Public Review URL</dt>
                        <dd class="mt-1 break-all sm:col-span-2 sm:mt-0">
                            <code class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-800">{{ $publicUrl }}</code>
                        </dd>
                    </div>
                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-slate-500">Business Slug</dt>
                        <dd class="mt-1 sm:col-span-2 sm:mt-0">
                            <code class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-800">{{ $business->slug }}</code>
                        </dd>
                    </div>
                </dl>

                @if ($isLivePublicly)
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a href="{{ $publicUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                            <span>Preview Public Review Page</span>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 00-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 00.75-.75v-4a.75.75 0 011.5 0v4A2.25 2.25 0 0112.75 17h-8.5A2.25 2.25 0 012 14.75v-8.5A2.25 2.25 0 014.25 4h5a.75.75 0 010 1.5h-5z" clip-rule="evenodd" />
                                <path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 001.06.053L16.5 4.44v2.81a.75.75 0 001.5 0v-4.5a.75.75 0 00-.75-.75h-4.5a.75.75 0 000 1.5h2.553l-9.056 8.194a.75.75 0 00-.053 1.06z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="{{ route('businesses.qr.show', $business) }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                            View &amp; Download QR
                        </a>
                    </div>
                @else
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        This public review page is currently hidden from customers.
                        @if (! $isBusinessActive)
                            Set the business status to <strong>Active</strong> in settings to make it accessible.
                        @else
                            Enable <strong>Public Review Page</strong> in settings to make it accessible.
                        @endif
                    </div>
                @endif
            </section>

            <x-funnel-analytics-panel
                :analytics="$analytics"
                :filter-route="route('businesses.show', $business)"
            />
        </div>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Settings Summary</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Default Tone</dt>
                        <dd class="font-medium text-slate-900">{{ ucfirst($business->setting?->default_tone ?? 'friendly') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Public Page</dt>
                        <dd class="font-medium {{ ($business->setting?->is_public_page_enabled ?? true) ? 'text-emerald-700' : 'text-slate-500' }}">
                            {{ ($business->setting?->is_public_page_enabled ?? true) ? 'Enabled' : 'Disabled' }}
                        </dd>
                    </div>
                    @if ($business->setting?->primary_color)
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Primary Color</dt>
                            <dd class="flex items-center gap-2 font-mono text-xs text-slate-700">
                                <span class="inline-block h-4 w-4 rounded border border-slate-200" style="background-color: {{ $business->setting->primary_color }}"></span>
                                {{ $business->setting->primary_color }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Team Members</h2>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach ($business->users as $member)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-500">{{ $member->email }}</p>
                            </div>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                {{ ucfirst($member->pivot->role ?? 'member') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>

