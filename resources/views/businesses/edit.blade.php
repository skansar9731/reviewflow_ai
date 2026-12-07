<x-app-layout :title="'Edit ' . $business->name">
    <div class="mb-6">
        <a href="{{ route('businesses.show', $business) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
            &larr; Back to {{ $business->name }}
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Manage Business</h1>
        <p class="mt-1 text-sm text-slate-600">Update your business profile, logo, Google review link, and page settings.</p>
    </div>

    <div class="max-w-3xl space-y-8">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Business Profile</h2>
            <p class="mt-1 mb-6 text-sm text-slate-600">Core details displayed to your customers and team.</p>

            <form method="POST" action="{{ route('businesses.update', $business) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('businesses._form', ['business' => $business])

                <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                    <a href="{{ route('businesses.show', $business) }}"
                       class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        Save Profile
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="text-lg font-semibold text-slate-900">Review Page &amp; AI Settings</h2>
            <p class="mt-1 mb-6 text-sm text-slate-600">Configure default branding and tone preferences for this business.</p>

            @php($setting = $business->setting)

            <form method="POST" action="{{ route('businesses.settings.update', $business) }}" class="space-y-6">
                @csrf
                @method('PATCH')

                <div class="grid gap-6 sm:grid-cols-3">
                    <div>
                        <label for="default_tone" class="block text-sm font-medium text-slate-700">Default Review Tone</label>
                        <select id="default_tone" name="default_tone"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @foreach (['friendly' => 'Friendly', 'professional' => 'Professional', 'warm' => 'Warm', 'concise' => 'Concise'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('default_tone', $setting?->default_tone ?? 'friendly') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('default_tone')" />
                    </div>

                    <div>
                        <label for="primary_color" class="block text-sm font-medium text-slate-700">Primary Brand Color</label>
                        <input id="primary_color" name="primary_color" type="text"
                               value="{{ old('primary_color', $setting?->primary_color ?? '#4F46E5') }}"
                               placeholder="#4F46E5"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('primary_color')" />
                    </div>

                    <div>
                        <label for="accent_color" class="block text-sm font-medium text-slate-700">Accent Color</label>
                        <input id="accent_color" name="accent_color" type="text"
                               value="{{ old('accent_color', $setting?->accent_color ?? '#7C3AED') }}"
                               placeholder="#7C3AED"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('accent_color')" />
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="welcome_heading" class="block text-sm font-medium text-slate-700">Welcome Heading</label>
                        <input id="welcome_heading" name="welcome_heading" type="text"
                               value="{{ old('welcome_heading', $setting?->welcome_heading) }}"
                               placeholder="How was your visit today?"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('welcome_heading')" />
                    </div>

                    <div>
                        <label for="welcome_subheading" class="block text-sm font-medium text-slate-700">Welcome Subheading</label>
                        <input id="welcome_subheading" name="welcome_subheading" type="text"
                               value="{{ old('welcome_subheading', $setting?->welcome_subheading) }}"
                               placeholder="Share your honest experience in seconds."
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <x-input-error :messages="$errors->get('welcome_subheading')" />
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <input id="is_public_page_enabled" name="is_public_page_enabled" type="checkbox" value="1"
                           @checked(old('is_public_page_enabled', $setting?->is_public_page_enabled ?? true))
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="is_public_page_enabled" class="text-sm text-slate-700">
                        Enable public review page
                    </label>
                </div>

                @php($customTopicsText = old('experience_topics_text', implode("\n", $setting?->preferences['experience_topics'] ?? [])))
                <div>
                    <label for="experience_topics_text" class="block text-sm font-medium text-slate-700">
                        Custom Experience Topics <span class="font-normal text-slate-400">(Optional, one per line)</span>
                    </label>
                    <textarea id="experience_topics_text" name="experience_topics_text" rows="4"
                              placeholder="Leave blank to use default topics for {{ $business->category ?? 'your category' }}"
                              class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $customTopicsText }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Customers will choose from these topics on your public review page.
                    </p>
                    <x-input-error :messages="$errors->get('experience_topics_text')" />
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-6">
                    <button type="submit"
                            class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                        Save Settings
                    </button>
                </div>
            </form>
        </section>

        @can('delete', $business)
            <section class="rounded-2xl border border-rose-200 bg-rose-50/50 p-6 sm:p-8">
                <h2 class="text-lg font-semibold text-rose-900">Danger Zone</h2>
                <p class="mt-1 text-sm text-rose-700">
                    Permanently deleting this business removes its profile, memberships, and settings. This action cannot be undone.
                </p>

                <form method="POST" action="{{ route('businesses.destroy', $business) }}" class="mt-4"
                      onsubmit="return confirm('Are you sure you want to delete {{ addslashes($business->name) }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-rose-700">
                        Delete Business
                    </button>
                </form>
            </section>
        @endcan
    </div>
</x-app-layout>

