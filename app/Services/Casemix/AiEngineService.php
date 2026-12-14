<?php

namespace App\Services\Casemix;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class AiEngineService
{
    public function getStatus(): array
    {
        $mode = SystemSetting::getValue('ai_mode', 'hybrid_local');
        $ollamaUrl = rtrim((string) SystemSetting::getValue('ollama_endpoint', 'http://127.0.0.1:11434'), '/');
        $ollamaModel = (string) SystemSetting::getValue('ollama_model', 'llama3.1:8b');
        $externalEnabled = SystemSetting::getValue('external_ai_enabled', '0') === '1';

        $ollamaReachable = false;
        $ollamaModels = [];
        try {
            $resp = Http::timeout(2)->get($ollamaUrl.'/api/tags');
            if ($resp->successful()) {
                $ollamaReachable = true;
                $ollamaModels = collect($resp->json('models', []))->pluck('name')->all();
            }
        } catch (\Throwable $e) {
            $ollamaReachable = false;
        }

        return [
            'mode' => $mode,
            'ollama_url' => $ollamaUrl,
            'ollama_model' => $ollamaModel,
            'ollama_reachable' => $ollamaReachable,
            'ollama_models' => $ollamaModels,
            'external_enabled' => $externalEnabled,
            'anonymize_external' => SystemSetting::getValue('anonymize_before_external_ai', '1') === '1',
        ];
    }

    /**
     * Generate executive narrative or clinical casemix insight using Ollama (preferred local AI),
     * optional anonymized external API, or deterministic rule-based Indonesian medical narrative fallback.
     */
    public function generateExecutiveNarrative(array $metrics, string $fallbackNarrative): array
    {
        $mode = SystemSetting::getValue('ai_mode', 'hybrid_local');

        if ($mode === 'rule_based') {
            return ['provider' => 'clinical_rule_engine', 'narrative' => $fallbackNarrative];
        }

        $safeMetrics = $this->sanitizePayload($metrics);
        $prompt = "Anda adalah Konsultan Casemix BPJS & Keuangan Rumah Sakit Indonesia.\n"
            . "Buat ringkasan eksekutif singkat (maksimal 3 paragraf, bahasa Indonesia formal untuk Direksi RS) berdasarkan data agregat berikut.\n"
            . "ATURAN KETAT: Jangan pernah menyarankan upcoding, diagnosis fiktif, pemecahan episode, atau manipulasi klaim. Fokus pada verifikasi rekam medis, kelengkapan dokumentasi DPJP, dan audit koding resmi.\n"
            . 'DATA AGREGAT: '.json_encode($safeMetrics, JSON_UNESCAPED_UNICODE);

        if (in_array($mode, ['ollama', 'hybrid_local'], true)) {
            $ollamaText = $this->callOllama($prompt);
            if (filled($ollamaText)) {
                return ['provider' => 'ollama_local', 'narrative' => $ollamaText];
            }
        }

        if ($mode === 'external_api' && SystemSetting::getValue('external_ai_enabled', '0') === '1') {
            $extText = $this->callExternalApi($prompt);
            if (filled($extText)) {
                return ['provider' => 'external_api_anonymized', 'narrative' => $extText];
            }
        }

        return ['provider' => 'clinical_rule_engine', 'narrative' => $fallbackNarrative];
    }

    protected function callOllama(string $prompt): ?string
    {
        $endpoint = rtrim((string) SystemSetting::getValue('ollama_endpoint', 'http://127.0.0.1:11434'), '/');
        $model = (string) SystemSetting::getValue('ollama_model', 'llama3.1:8b');
        $timeout = max(3, (int) SystemSetting::getValue('ollama_timeout', '25'));

        try {
            $response = Http::timeout($timeout)->post($endpoint.'/api/generate', [
                'model' => $model,
                'prompt' => $prompt,
                'stream' => false,
                'options' => [
                    'temperature' => 0.2,
                ],
            ]);

            if ($response->successful()) {
                $text = trim((string) $response->json('response', ''));

                return $text !== '' ? $text : null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    protected function callExternalApi(string $prompt): ?string
    {
        $endpoint = trim((string) SystemSetting::getValue('external_ai_endpoint', ''));
        $apiKey = trim((string) SystemSetting::getValue('external_ai_api_key', ''));
        $model = (string) SystemSetting::getValue('external_ai_model', 'gpt-4o-mini');

        if ($endpoint === '' || $apiKey === '') {
            return null;
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post($endpoint, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Anda adalah asisten analisis Casemix INA-CBG BPJS rumah sakit di Indonesia.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.2,
                ]);

            if ($response->successful()) {
                $text = trim((string) $response->json('choices.0.message.content', ''));

                return $text !== '' ? $text : null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * Strip any accidental PII keys before sending metrics to external or LLM context.
     */
    public function sanitizePayload(array $data): array
    {
        $sensitiveKeys = ['no_sep', 'no_peserta', 'patient_name', 'patient_mrn', 'no_kartu', 'nama_pasien', 'no_rm'];
        $clean = [];
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string) $k), $sensitiveKeys, true)) {
                $clean[$k] = '[REDACTED]';
                continue;
            }
            $clean[$k] = is_array($v) ? $this->sanitizePayload($v) : $v;
        }

        return $clean;
    }
}
