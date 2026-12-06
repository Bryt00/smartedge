<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiAssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SettingController extends Controller
{
    public function __construct(
        private readonly AiAssessmentService $aiService
    ) {}

    /**
     * Display the Institutional Settings & Policies configuration portal.
     */
    public function index(Request $request): InertiaResponse
    {
        $grouped = Setting::getGrouped();

        // Mask stored AI API keys so raw secrets are never echoed back in plaintext HTML props
        if (isset($grouped['academic']) && is_array($grouped['academic'])) {
            foreach ($grouped['academic'] as &$item) {
                if (($item['key'] ?? '') === 'gemini_api_key') {
                    $raw = trim((string) ($item['value'] ?? ''));
                    if ($raw !== '') {
                        $item['value'] = '••••••••' . substr($raw, -4);
                        $item['raw_value'] = $item['value'];
                    }
                }
            }
            unset($item);
        }

        $aiCfg = $this->aiService->getConfig();

        return Inertia::render('Portals/Settings', [
            'pageId' => 'settings',
            'activeSidebar' => 'settings',
            'groupedSettings' => $grouped,
            'letterConfig' => app(\App\Services\Admissions\AdmissionLetterService::class)->getConfigurationPayload(),
            'aiConfig' => [
                'provider' => $aiCfg['provider'],
                'enabled' => $aiCfg['enabled'],
                'configured' => $aiCfg['configured'],
                'hasEnvGeminiKey' => trim((string) config('smartedge.ai.gemini.api_key', '')) !== '',
                'activeModel' => $aiCfg['model'],
                'draftMode' => $aiCfg['draft_mode'],
                'supportedGeminiModels' => $this->aiService->supportedModels(),
            ],
            'title' => 'Institutional Settings & Policies | SmartEdge Tech Academy',
            'headerTitle' => 'Institutional Settings & Policies',
            'headerSubtitle' => 'Dynamic administrative governance over academy identity, admissions rules, academic rubrics, AI marking, and published policies',
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ]);
    }

    /**
     * Persist administrative changes to institutional settings and policies.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $userId = $user?->id ? (int) $user->id : null;

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        $updatedKeys = [];

        foreach ($validated['settings'] as $key => $val) {
            $stringKey = (string) $key;

            // Preserve existing secrets if admin saved form without modifying masked API key
            if ($stringKey === 'gemini_api_key' && is_string($val) && str_starts_with(trim($val), '••••')) {
                continue;
            }

            Setting::set($stringKey, $val, $userId);
            $updatedKeys[] = $stringKey;
        }

        AuditLog::record(
            'institutional_settings_updated',
            'system_settings',
            'global',
            [
                'updated_keys' => $updatedKeys,
                'count' => count($updatedKeys),
            ],
            $userId,
            $request
        );

        return back()->with('success', 'Institutional configurations and policies have been updated successfully.');
    }

    /**
     * Live health & latency check against the Google AI Studio (Gemini) API from Academic & Grading Settings.
     */
    public function testAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:300'],
            'model' => ['nullable', 'string', 'max:120'],
        ]);

        $candidateKey = trim((string) ($validated['api_key'] ?? ''));
        if (str_starts_with($candidateKey, '••••')) {
            $candidateKey = '';
        }

        $result = $this->aiService->testConnection(
            overrideKey: $candidateKey !== '' ? $candidateKey : null,
            overrideModel: ! empty($validated['model']) ? (string) $validated['model'] : null
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
