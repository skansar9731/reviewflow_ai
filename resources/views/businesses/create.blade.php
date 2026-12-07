<x-app-layout title="Create Business">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('dashboard') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                &larr; Back to Dashboard
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Create a New Business</h1>
            <p class="mt-1 text-sm text-slate-600">Set up your business profile to get started with GSM DIGITAL SOLUTIONS AI.</p>
        </div>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        <form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data">
            @csrf

            @include('businesses._form')

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('dashboard') }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Create Business
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

