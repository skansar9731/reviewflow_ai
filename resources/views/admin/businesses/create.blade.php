<x-admin-layout title="Create Customer & Business">
    <div class="mb-6">
        <a href="{{ route('admin.businesses.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
            &larr; Back to Businesses
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Provision Customer &amp; Business</h1>
        <p class="mt-1 text-sm text-slate-600">
            Create a customer account (or link an existing email) and set up their business profile, branding, and settings.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.businesses.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-8">
        @csrf

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-base font-semibold text-slate-900">1. Customer Account</h2>
            <p class="mt-1 mb-5 text-xs text-slate-500">
                New customers receive a secure one-time password setup link. Existing customer emails are linked without duplicating accounts.
            </p>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="customer_name" class="block text-sm font-medium text-slate-700">
                        Customer Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <x-input-error :messages="$errors->get('customer_name')" />
                </div>

                <div>
                    <label for="customer_email" class="block text-sm font-medium text-slate-700">
                        Customer Email <span class="text-rose-500">*</span>
                    </label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <x-input-error :messages="$errors->get('customer_email')" />
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-base font-semibold text-slate-900">2. Business Information</h2>
            <div class="mt-5 space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="business_name" class="block text-sm font-medium text-slate-700">
                            Business Name <span class="text-rose-500">*</span>
                        </label>
                        <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" required
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('business_name')" />
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-slate-700">
                            Business Category <span class="text-rose-500">*</span>
                        </label>
                        <select id="category" name="category" required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">Select a category</option>
                            @foreach (\App\Models\Business::CATEGORIES as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category')" />
                    </div>
                </div>

                <div id="admin-custom-category" class="{{ old('category') === 'Other' ? '' : 'hidden' }}">
                    <label for="custom_category" class="block text-sm font-medium text-slate-700">Custom Category</label>
                    <input id="custom_category" name="custom_category" type="text" value="{{ old('custom_category') }}"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="slug" class="block text-sm font-medium text-slate-700">Slug (Optional)</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug') }}" placeholder="auto-generated"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('slug')" />
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-slate-700">Initial Status</label>
                        <select id="status" name="status"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="{{ \App\Models\Business::STATUS_ACTIVE }}" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="{{ \App\Models\Business::STATUS_INACTIVE }}" @selected(old('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">Business Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="website" class="block text-sm font-medium text-slate-700">Website URL</label>
                        <input id="website" name="website" type="url" value="{{ old('website') }}" placeholder="https://example.com"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('website')" />
                    </div>

                    <div>
                        <label for="google_review_url" class="block text-sm font-medium text-slate-700">Google Review URL (HTTPS)</label>
                        <input id="google_review_url" name="google_review_url" type="url" value="{{ old('google_review_url') }}" placeholder="https://g.page/r/.../review"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('google_review_url')" />
                    </div>
                </div>

                <div>
                    <label for="logo" class="block text-sm font-medium text-slate-700">Business Logo (Optional, max 2 MB)</label>
                    <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp"
                           class="mt-1.5 block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700">
                    <x-input-error :messages="$errors->get('logo')" />
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-base font-semibold text-slate-900">3. Optional Branding &amp; Review Settings</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="primary_color" class="block text-sm font-medium text-slate-700">Primary Brand Color</label>
                    <input id="primary_color" name="primary_color" type="text" value="{{ old('primary_color', '#4F46E5') }}" placeholder="#4F46E5"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <x-input-error :messages="$errors->get('primary_color')" />
                </div>

                <div>
                    <label for="default_tone" class="block text-sm font-medium text-slate-700">Default Tone</label>
                    <select id="default_tone" name="default_tone"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @foreach (config('reviewflow.tones', ['friendly' => 'Friendly']) as $key => $label)
                            <option value="{{ $key }}" @selected(old('default_tone', 'friendly') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="welcome_heading" class="block text-sm font-medium text-slate-700">Welcome Heading</label>
                    <input id="welcome_heading" name="welcome_heading" type="text" value="{{ old('welcome_heading') }}"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <div>
                    <label for="welcome_subheading" class="block text-sm font-medium text-slate-700">Welcome Subheading</label>
                    <input id="welcome_subheading" name="welcome_subheading" type="text" value="{{ old('welcome_subheading') }}"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
            </div>

            <div class="mt-4 flex items-center gap-2">
                <input id="is_public_page_enabled" name="is_public_page_enabled" type="checkbox" value="1" @checked(old('is_public_page_enabled', true))
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="is_public_page_enabled" class="text-sm text-slate-700">Enable public review page immediately</label>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.businesses.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit"
                    class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                Provision Customer &amp; Business
            </button>
        </div>
    </form>

    <script>
        document.getElementById('category')?.addEventListener('change', function () {
            document.getElementById('admin-custom-category')?.classList.toggle('hidden', this.value !== 'Other');
        });
    </script>
</x-admin-layout>

