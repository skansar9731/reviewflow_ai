@props(['business' => null])

@php
    $isEdit = $business !== null;
    $currentCategory = old('category', $business?->category ?? '');
    $isPredefined = in_array($currentCategory, \App\Models\Business::CATEGORIES, true);
    $selectedCategory = $currentCategory === '' ? '' : ($isPredefined ? $currentCategory : 'Other');
    $customCategoryValue = old('custom_category', (! $isPredefined && $currentCategory !== '') ? $currentCategory : '');
@endphp

<div class="space-y-6">
    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">
                Business Name <span class="text-rose-500">*</span>
            </label>
            <input id="name" name="name" type="text" value="{{ old('name', $business?->name) }}" required
                   placeholder="e.g. Sunrise Dental Clinic"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="category" class="block text-sm font-medium text-slate-700">
                Business Category <span class="text-rose-500">*</span>
            </label>
            <select id="category" name="category" required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <option value="">Select a category</option>
                @foreach (\App\Models\Business::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected($selectedCategory === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category')" />
        </div>
    </div>

    <div id="custom-category-wrapper" class="{{ $selectedCategory === 'Other' ? '' : 'hidden' }}">
        <label for="custom_category" class="block text-sm font-medium text-slate-700">
            Custom Category / Industry
        </label>
        <input id="custom_category" name="custom_category" type="text" value="{{ $customCategoryValue }}"
               placeholder="Describe your business category (e.g. Pet Grooming, Architecture Studio)"
               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <p class="mt-1 text-xs text-slate-500">Optional: specify a custom category if none of the predefined options fit.</p>
        <x-input-error :messages="$errors->get('custom_category')" />
    </div>

    <div>
        <label for="slug" class="block text-sm font-medium text-slate-700">
            Business Slug @if ($isEdit)<span class="text-rose-500">*</span>@endif
        </label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $business?->slug) }}"
               @if ($isEdit) required @endif
               placeholder="auto-generated-from-name"
               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        <p class="mt-1 text-xs text-slate-500">
            Used for your unique public review page URL. Leave blank on creation to generate automatically.
        </p>
        <x-input-error :messages="$errors->get('slug')" />
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-slate-700">Business Description</label>
        <textarea id="description" name="description" rows="3"
                  placeholder="Briefly describe what your business does and what customers appreciate most..."
                  class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('description', $business?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label for="website" class="block text-sm font-medium text-slate-700">Website URL</label>
            <input id="website" name="website" type="url" value="{{ old('website', $business?->website) }}"
                   placeholder="https://example.com"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            <x-input-error :messages="$errors->get('website')" />
        </div>

        <div>
            <label for="google_review_url" class="block text-sm font-medium text-slate-700">Google Review URL</label>
            <input id="google_review_url" name="google_review_url" type="url" value="{{ old('google_review_url', $business?->google_review_url) }}"
                   placeholder="https://g.page/r/your-place-id/review"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            <p class="mt-1 text-xs text-slate-500">Customers will open this link to submit their review on Google.</p>
            <x-input-error :messages="$errors->get('google_review_url')" />
        </div>
    </div>

    @if ($isEdit)
        <div>
            <label for="status" class="block text-sm font-medium text-slate-700">Business Status</label>
            <select id="status" name="status" required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 sm:max-w-xs">
                <option value="{{ \App\Models\Business::STATUS_ACTIVE }}" @selected(old('status', $business->status) === \App\Models\Business::STATUS_ACTIVE)>Active</option>
                <option value="{{ \App\Models\Business::STATUS_INACTIVE }}" @selected(old('status', $business->status) === \App\Models\Business::STATUS_INACTIVE)>Inactive</option>
            </select>
            <x-input-error :messages="$errors->get('status')" />
        </div>
    @endif

    <div>
        <label for="logo" class="block text-sm font-medium text-slate-700">Business Logo</label>
        @if ($isEdit && $business->logoUrl())
            <div class="mt-2 mb-3 flex items-center gap-4">
                <img src="{{ $business->logoUrl() }}" alt="{{ $business->name }} logo"
                     class="h-14 w-14 rounded-xl border border-slate-200 object-cover">
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600">
                    <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Remove current logo
                </label>
            </div>
        @endif
        <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp"
               class="mt-1.5 block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
        <p class="mt-1 text-xs text-slate-500">JPG, JPEG, PNG, or WEBP up to 2 MB.</p>
        <x-input-error :messages="$errors->get('logo')" />
    </div>
</div>

<script>
    document.getElementById('category')?.addEventListener('change', function () {
        const wrapper = document.getElementById('custom-category-wrapper');
        if (!wrapper) return;
        wrapper.classList.toggle('hidden', this.value !== 'Other');
    });
</script>

