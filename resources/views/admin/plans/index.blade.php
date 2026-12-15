<x-admin-layout title="Subscription Plans">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Subscription Plans</h1>
            <p class="mt-1 text-sm text-slate-600">Configure plan pricing, durations, descriptions, and availability.</p>
        </div>
        <a href="{{ route('admin.subscriptions.index') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 sm:w-auto">
            &larr; Back to Subscriptions
        </a>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($plans as $plan)
            <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h2>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20' }}">
                                {{ $plan->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $plan->duration_months }} {{ Str::plural('month', $plan->duration_months) }} · {{ $plan->subscriptions_count }} {{ Str::plural('subscription', $plan->subscriptions_count) }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold transition {{ $plan->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                            {{ $plan->is_active ? 'Disable' : 'Enable' }}
                        </button>
                    </form>
                </div>

                <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Plan Name</label>
                            <input type="text" name="name" value="{{ $plan->name }}" required
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Duration (Months)</label>
                            <input type="number" name="duration_months" value="{{ $plan->duration_months }}" min="1" max="36" required
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Price</label>
                            <input type="number" name="price" step="0.01" min="0" value="{{ $plan->price }}" required
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Currency</label>
                            <input type="text" name="currency" value="{{ $plan->currency }}" maxlength="10" required
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Description</label>
                        <textarea name="description" rows="2"
                                  class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">{{ $plan->description }}</textarea>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($plan->is_active)
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Available for assignment
                        </label>
                        <button type="submit"
                                class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                            Save Plan
                        </button>
                    </div>
                </form>
            </section>
        @endforeach
    </div>
</x-admin-layout>
