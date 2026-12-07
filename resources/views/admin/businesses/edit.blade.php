<x-admin-layout :title="'Edit ' . $business->name">
    <div class="mb-6">
        <a href="{{ route('admin.businesses.show', $business) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
            &larr; Back to {{ $business->name }}
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Edit Business</h1>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        <form method="POST" action="{{ route('admin.businesses.update', $business) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('businesses._form', ['business' => $business])

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('admin.businesses.show', $business) }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>

