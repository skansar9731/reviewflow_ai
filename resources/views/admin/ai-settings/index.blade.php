<x-admin-layout title="AI Provider & Model Settings">
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">AI Provider &amp; Model Management</h1>
        <p class="mt-1 text-sm text-slate-500">
            Configure primary/secondary AI providers, verify model availability, and monitor operational health without exposing credentials.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Provider Overview Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Primary Provider</p>
            <p class="mt-1 text-base font-bold text-slate-900">{{ strtoupper($primaryProvider) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Secondary Failover</p>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $secondaryProvider ? strtoupper($secondaryProvider) : 'None' }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Gemini</p>
            <p class="mt-1 text-sm font-bold {{ $geminiEnabled ? 'text-emerald-700' : 'text-slate-500' }}">
                {{ $geminiEnabled ? 'Enabled' : 'Disabled' }}
            </p>
            <p class="mt-0.5 truncate text-[11px] text-slate-500">Model: {{ $geminiActiveModel }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">OpenAI</p>
            <p class="mt-1 text-sm font-bold {{ $openaiEnabled ? 'text-emerald-700' : 'text-slate-500' }}">
                {{ $openaiEnabled ? 'Enabled' : 'Disabled' }}
            </p>
            <p class="mt-0.5 truncate text-[11px] text-slate-500">Model: {{ $openaiActiveModel }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Template Fallback</p>
            <p class="mt-1 text-sm font-bold {{ $fallbackEnabled ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $fallbackEnabled ? 'Active Safety Net' : 'Disabled' }}
            </p>
            <p class="mt-0.5 text-[11px] text-slate-500">7d calls: {{ $stats['total_7d'] }} ({{ $stats['success_7d'] }} ok)</p>
        </div>
    </div>

    {{-- Provider Configuration Form --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <h2 class="text-base font-semibold text-slate-900">Provider Routing &amp; Credentials</h2>
        <p class="mt-0.5 text-xs text-slate-500">
            API keys are encrypted at rest and masked on screen. Leave key inputs blank to preserve existing credentials.
        </p>

        <form method="POST" action="{{ route('admin.ai-settings.update') }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="primary_provider" class="block text-xs font-medium text-slate-700">Primary Provider</label>
                    <select id="primary_provider" name="primary_provider" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="gemini" @selected($primaryProvider === 'gemini')>Gemini</option>
                        <option value="openai" @selected($primaryProvider === 'openai')>OpenAI</option>
                        <option value="fallback" @selected($primaryProvider === 'fallback')>Template Fallback Only</option>
                    </select>
                </div>

                <div>
                    <label for="secondary_provider" class="block text-xs font-medium text-slate-700">Secondary Provider (Failover)</label>
                    <select id="secondary_provider" name="secondary_provider" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">None</option>
                        <option value="gemini" @selected($secondaryProvider === 'gemini')>Gemini</option>
                        <option value="openai" @selected($secondaryProvider === 'openai')>OpenAI</option>
                    </select>
                </div>

                <div>
                    <label for="request_timeout" class="block text-xs font-medium text-slate-700">Request Timeout (seconds)</label>
                    <input id="request_timeout" name="request_timeout" type="number" min="3" max="60"
                           value="{{ old('request_timeout', $requestTimeout) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" />
                </div>
            </div>

            <div class="flex flex-wrap gap-5 pt-1">
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="gemini_enabled" value="1" @checked($geminiEnabled) class="rounded border-slate-300 text-indigo-600" />
                    Enable Gemini Provider
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="openai_enabled" value="1" @checked($openaiEnabled) class="rounded border-slate-300 text-indigo-600" />
                    Enable OpenAI Provider
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="fallback_enabled" value="1" @checked($fallbackEnabled) class="rounded border-slate-300 text-indigo-600" />
                    Enable Template Fallback
                </label>
            </div>

            <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-3">
                <div>
                    <label for="gemini_api_key" class="block text-xs font-medium text-slate-700">
                        Gemini API Key <span class="font-normal text-slate-500">({{ $geminiKeyMasked }})</span>
                    </label>
                    <input id="gemini_api_key" name="gemini_api_key" type="password" autocomplete="new-password"
                           placeholder="Leave blank to keep current key"
                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" />
                </div>

                <div>
                    <label for="openai_api_key" class="block text-xs font-medium text-slate-700">
                        OpenAI API Key <span class="font-normal text-slate-500">({{ $openaiKeyMasked }})</span>
                    </label>
                    <input id="openai_api_key" name="openai_api_key" type="password" autocomplete="new-password"
                           placeholder="Leave blank to keep current key"
                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" />
                </div>

                <div>
                    <label for="openai_base_url" class="block text-xs font-medium text-slate-700">OpenAI Base URL</label>
                    <input id="openai_base_url" name="openai_base_url" type="url"
                           value="{{ old('openai_base_url', $openaiBaseUrl) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" />
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700">
                    Save Provider Settings
                </button>
            </div>
        </form>
    </section>

    {{-- Model Catalog --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Model Catalog &amp; Health Verification</h2>
                <p class="text-xs text-slate-500">Models must pass a live health check before explicit Super Admin activation.</p>
            </div>
        </div>

        {{-- Mobile Cards --}}
        <div class="mt-4 space-y-3 md:hidden">
            @foreach ($models as $model)
                <article class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $model->display_name }}</p>
                            <p class="text-[11px] text-slate-500">{{ strtoupper($model->provider) }} · <code>{{ $model->model_id }}</code></p>
                        </div>
                        @if ($model->is_active)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">Active</span>
                        @else
                            <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">Inactive</span>
                        @endif
                    </div>

                    <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
                        <span>Verification: <strong>{{ ucfirst($model->verification_status) }}</strong></span>
                        <span>Health: <strong>{{ ucfirst($model->health_status) }}</strong></span>
                    </div>

                    @if ($model->last_error_message)
                        <p class="mt-1.5 text-[11px] text-rose-700">{{ $model->last_error_message }}</p>
                    @endif

                    <div class="mt-3 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.ai-settings.models.test', $model) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700">
                                Test Model
                            </button>
                        </form>
                        @if (! $model->is_active && $model->canBeActivated())
                            <form method="POST" action="{{ route('admin.ai-settings.models.activate', $model) }}" class="flex items-center gap-1.5">
                                @csrf
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-700">
                                    <input type="checkbox" name="confirm_activation" value="1" required class="rounded border-slate-300" />
                                    Confirm
                                </label>
                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white">
                                    Activate
                                </button>
                            </form>
                        @elseif ($model->is_active)
                            <form method="POST" action="{{ route('admin.ai-settings.models.deactivate', $model) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 font-semibold text-rose-700">
                                    Deactivate
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Provider</th>
                        <th class="px-4 py-3">Model</th>
                        <th class="px-4 py-3">Verification</th>
                        <th class="px-4 py-3">Health</th>
                        <th class="px-4 py-3">Last Tested</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($models as $model)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ strtoupper($model->provider) }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $model->display_name }}</p>
                                <p class="text-[11px] text-slate-500"><code>{{ $model->model_id }}</code></p>
                                @if ($model->last_error_message)
                                    <p class="mt-1 text-[11px] text-rose-700">{{ $model->last_error_message }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ ucfirst($model->verification_status) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ ucfirst($model->health_status) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $model->last_tested_at?->format('M d, H:i') ?? 'Never' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($model->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">Active</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('admin.ai-settings.models.test', $model) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-50">
                                            Test Model
                                        </button>
                                    </form>
                                    @if (! $model->is_active && $model->canBeActivated())
                                        <form method="POST" action="{{ route('admin.ai-settings.models.activate', $model) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <label class="inline-flex items-center gap-1 text-[11px] text-slate-700">
                                                <input type="checkbox" name="confirm_activation" value="1" required class="rounded border-slate-300" />
                                                Confirm
                                            </label>
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-700">
                                                Activate
                                            </button>
                                        </form>
                                    @elseif ($model->is_active)
                                        <form method="POST" action="{{ route('admin.ai-settings.models.deactivate', $model) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-50">
                                                Deactivate
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Add Model Form --}}
        <form method="POST" action="{{ route('admin.ai-settings.models.store') }}" class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-4">
            @csrf
            <select name="provider" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900">
                <option value="gemini">Gemini</option>
                <option value="openai">OpenAI</option>
            </select>
            <input name="model_id" type="text" required placeholder="Model ID (e.g. gemini-2.5-flash)"
                   class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900" />
            <input name="display_name" type="text" required placeholder="Display Name"
                   class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900" />
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Add Model to Catalog
            </button>
        </form>
    </section>

    {{-- Operational Monitoring Logs --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Recent AI Operational Events</h2>
                <p class="text-xs text-slate-500">Metadata only (no prompts, review drafts, PII, or API keys).</p>
            </div>
            <form method="POST" action="{{ route('admin.ai-settings.logs.prune') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Prune Logs (&gt;30d)
                </button>
            </form>
        </div>

        @if ($recentLogs->isEmpty())
            <p class="py-6 text-center text-xs text-slate-500">No AI operational events recorded yet.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Time</th>
                            <th class="px-3 py-2">Provider</th>
                            <th class="px-3 py-2">Model</th>
                            <th class="px-3 py-2">Operation</th>
                            <th class="px-3 py-2">Outcome</th>
                            <th class="px-3 py-2">Duration</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-2 text-slate-500">{{ $log->created_at?->format('M d, H:i:s') }}</td>
                                <td class="whitespace-nowrap px-3 py-2 font-semibold text-slate-800">{{ strtoupper($log->provider) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-slate-600"><code>{{ $log->model_id ?: '—' }}</code></td>
                                <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $log->operation_type }}</td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    @if ($log->success)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Success</span>
                                    @else
                                        <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">{{ $log->failure_category ?: 'failed' }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-slate-500">{{ $log->duration_ms !== null ? $log->duration_ms . ' ms' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-admin-layout>
