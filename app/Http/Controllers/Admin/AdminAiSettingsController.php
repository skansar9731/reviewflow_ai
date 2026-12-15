<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiProviderLog;
use App\Models\AiProviderSetting;
use App\Services\AI\AiConfigurationService;
use App\Services\AI\AiHealthCheckService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAiSettingsController extends Controller
{
    public function index(AiConfigurationService $aiConfig): View
    {
        $aiConfig->ensureCatalogSeeded();

        $setting = $aiConfig->getSettings();
        $models = AiModel::query()
            ->orderBy('provider')
            ->orderByDesc('is_active')
            ->orderBy('display_name')
            ->get();

        $recentLogs = AiProviderLog::query()
            ->latest('created_at')
            ->limit(25)
            ->get();

        $stats = [
            'total_7d' => AiProviderLog::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'success_7d' => AiProviderLog::query()->where('created_at', '>=', now()->subDays(7))->where('success', true)->count(),
            'failed_7d' => AiProviderLog::query()->where('created_at', '>=', now()->subDays(7))->where('success', false)->count(),
        ];

        return view('admin.ai-settings.index', [
            'setting' => $setting,
            'primaryProvider' => $aiConfig->primaryProvider(),
            'secondaryProvider' => $aiConfig->secondaryProvider(),
            'fallbackEnabled' => $aiConfig->isFallbackEnabled(),
            'geminiEnabled' => $aiConfig->isProviderEnabled(AiProviderSetting::PROVIDER_GEMINI),
            'openaiEnabled' => $aiConfig->isProviderEnabled(AiProviderSetting::PROVIDER_OPENAI),
            'geminiKeyMasked' => $aiConfig->maskedKey($aiConfig->apiKey(AiProviderSetting::PROVIDER_GEMINI)),
            'openaiKeyMasked' => $aiConfig->maskedKey($aiConfig->apiKey(AiProviderSetting::PROVIDER_OPENAI)),
            'geminiActiveModel' => $aiConfig->modelId(AiProviderSetting::PROVIDER_GEMINI),
            'openaiActiveModel' => $aiConfig->modelId(AiProviderSetting::PROVIDER_OPENAI),
            'openaiBaseUrl' => $aiConfig->openaiBaseUrl(),
            'requestTimeout' => $aiConfig->timeout(),
            'models' => $models,
            'recentLogs' => $recentLogs,
            'stats' => $stats,
        ]);
    }

    public function updateSettings(Request $request, AiConfigurationService $aiConfig): RedirectResponse
    {
        $validated = $request->validate([
            'primary_provider' => ['required', Rule::in(AiProviderSetting::PROVIDERS)],
            'secondary_provider' => ['nullable', Rule::in([AiProviderSetting::PROVIDER_GEMINI, AiProviderSetting::PROVIDER_OPENAI])],
            'fallback_enabled' => ['nullable', 'boolean'],
            'gemini_enabled' => ['nullable', 'boolean'],
            'openai_enabled' => ['nullable', 'boolean'],
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'openai_base_url' => ['nullable', 'url', 'max:255'],
            'request_timeout' => ['required', 'integer', 'min:3', 'max:60'],
        ]);

        if (
            isset($validated['secondary_provider'])
            && $validated['secondary_provider'] === $validated['primary_provider']
        ) {
            return back()
                ->withErrors(['secondary_provider' => 'Secondary provider must differ from the primary provider.'])
                ->withInput($request->except(['gemini_api_key', 'openai_api_key']));
        }

        $setting = $aiConfig->getSettings() ?? new AiProviderSetting();

        $payload = [
            'primary_provider' => $validated['primary_provider'],
            'secondary_provider' => $validated['secondary_provider'] ?: null,
            'fallback_enabled' => $request->boolean('fallback_enabled'),
            'gemini_enabled' => $request->boolean('gemini_enabled'),
            'openai_enabled' => $request->boolean('openai_enabled'),
            'openai_base_url' => ! empty($validated['openai_base_url']) ? rtrim($validated['openai_base_url'], '/') : null,
            'request_timeout' => (int) $validated['request_timeout'],
            'updated_by' => $request->user()->getKey(),
        ];

        // Never overwrite an existing encrypted credential with a blank submission.
        if (is_string($validated['gemini_api_key'] ?? null) && trim($validated['gemini_api_key']) !== '') {
            $payload['gemini_api_key'] = trim($validated['gemini_api_key']);
        }

        if (is_string($validated['openai_api_key'] ?? null) && trim($validated['openai_api_key']) !== '') {
            $payload['openai_api_key'] = trim($validated['openai_api_key']);
        }

        $setting->fill($payload);
        $setting->save();

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', 'AI provider settings saved.');
    }

    public function storeModel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => ['required', Rule::in([AiProviderSetting::PROVIDER_GEMINI, AiProviderSetting::PROVIDER_OPENAI])],
            'model_id' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'display_name' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $exists = AiModel::query()
            ->where('provider', $validated['provider'])
            ->where('model_id', $validated['model_id'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'This model ID is already registered for ' . strtoupper($validated['provider']) . '.');
        }

        AiModel::query()->create([
            'provider' => $validated['provider'],
            'model_id' => trim($validated['model_id']),
            'display_name' => trim($validated['display_name']),
            'is_active' => false,
            'is_enabled' => true,
            'verification_status' => AiModel::VERIFICATION_UNTESTED,
            'health_status' => AiModel::HEALTH_UNKNOWN,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', 'Model added to catalog as untested. Run a health check before activating.');
    }

    public function testModel(AiModel $aiModel, AiHealthCheckService $healthService): RedirectResponse
    {
        $updated = $healthService->testModel($aiModel);

        if ($updated->isVerified()) {
            return redirect()
                ->route('admin.ai-settings.index')
                ->with('status', "{$updated->display_name} ({$updated->model_id}) passed health check and is verified for activation.");
        }

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('error', "{$updated->display_name} health check failed ({$updated->last_error_category}): {$updated->last_error_message}");
    }

    public function activateModel(Request $request, AiModel $aiModel): RedirectResponse
    {
        $request->validate([
            'confirm_activation' => ['accepted'],
        ], [
            'confirm_activation.accepted' => 'Explicit confirmation is required before activating a model.',
        ]);

        if (! $aiModel->canBeActivated()) {
            return redirect()
                ->route('admin.ai-settings.index')
                ->with('error', 'Model must be enabled and pass a health check before it can become active.');
        }

        DB::transaction(function () use ($aiModel): void {
            AiModel::query()
                ->where('provider', $aiModel->provider)
                ->update(['is_active' => false]);

            $aiModel->update(['is_active' => true]);
        });

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', "{$aiModel->display_name} ({$aiModel->model_id}) is now the active " . strtoupper($aiModel->provider) . ' model.');
    }

    public function deactivateModel(AiModel $aiModel): RedirectResponse
    {
        $aiModel->update(['is_active' => false]);

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', "{$aiModel->display_name} deactivated.");
    }

    public function pruneLogs(): RedirectResponse
    {
        $deleted = AiProviderLog::pruneOlderThanDays(30);

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', "Pruned {$deleted} AI operational log entries older than 30 days.");
    }
}
