<x-public-layout title="Page Unavailable">
    <div class="py-4 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
        </div>

        <h1 class="mt-4 text-xl font-bold text-slate-900">
            {{ $businessName ?? 'Review Page' }}
        </h1>
        <p class="mt-2 text-sm font-medium text-slate-700">
            This review page is currently unavailable.
        </p>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
            The business has temporarily paused its public review page. Please check back later or contact the business directly.
        </p>
    </div>
</x-public-layout>

