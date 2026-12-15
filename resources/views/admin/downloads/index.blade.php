<x-admin-layout title="App Downloads">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">App Downloads &amp; Install</h1>
            <p class="mt-1 text-sm text-slate-600">Official GSM DIGITAL SOLUTIONS AI Android APK and Progressive Web App (PWA) installation.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; Back to Dashboard
        </a>
    </div>

    @include('downloads.partials.cards', [
        'androidArtifact' => $androidArtifact,
        'androidDownloadRoute' => 'admin.downloads.android',
        'pwaManifestExists' => $pwaManifestExists,
        'pwaSwExists' => $pwaSwExists,
    ])
</x-admin-layout>
