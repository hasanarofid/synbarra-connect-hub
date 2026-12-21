<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\ProviderCredential;
use App\Models\SocialAccount;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiContentGenerator
{
    public const AI_PROVIDERS = ['gemini', 'openai'];

    /**
     * Return available AI providers for an organization without exposing secrets.
     *
     * @return array<int, array{key: string, name: string, model: string, configured: bool, source: string|null}>
     */
    public function availableProviders(int $organizationId): array
    {
        $saved = ProviderCredential::where('organization_id', $organizationId)
            ->whereIn('provider', self::AI_PROVIDERS)
            ->get()
            ->keyBy('provider');

        $out = [];
        foreach (self::AI_PROVIDERS as $key) {
            $def = ProviderCredential::PROVIDERS[$key];
            $cred = $saved->get($key);
            $envKey = config("services.{$key}.api_key");
            $hasDb = $cred !== null && ! empty($cred->api_key);
            $hasEnv = ! empty($envKey);

            $out[] = [
                'key' => $key,
                'name' => $def['name'],
                'model' => $hasDb
                    ? ($cred->model ?: config("services.{$key}.model"))
                    : (string) config("services.{$key}.model"),
                'configured' => $hasDb || $hasEnv,
                'source' => $hasDb ? 'database' : ($hasEnv ? 'env' : null),
            ];
        }

        return $out;
    }

    /**
     * Generate structured editorial content and platform variants.
     *
     * @param  array{provider: string, topic: string, product?: string|null, objective?: string|null, pillar?: string|null, language: string, tone?: string|null, platforms: array<int, string>, notes?: string|null}  $input
     * @return array<string, mixed>
     */
    public function generate(int $organizationId, Brand $brand, array $input): array
    {
        $provider = $input['provider'];
        if (! in_array($provider, self::AI_PROVIDERS, true)) {
            throw new RuntimeException('Provider AI tidak didukung.');
        }

        $resolved = $this->resolveCredential($organizationId, $provider);
        $prompt = $this->buildPrompt($brand, $input);

        $rawText = $provider === 'gemini'
            ? $this->callGemini($resolved['api_key'], $resolved['model'], $prompt)
            : $this->callOpenAi($resolved['api_key'], $resolved['model'], $prompt);

        return $this->normalizeOutput($rawText, $input['platforms']);
    }

    /**
     * @return array{api_key: string, model: string}
     */
    private function resolveCredential(int $organizationId, string $provider): array
    {
        $cred = ProviderCredential::where('organization_id', $organizationId)
            ->where('provider', $provider)
            ->first();

        if ($cred && ! empty($cred->api_key)) {
            return [
                'api_key' => $cred->api_key,
                'model' => $cred->model ?: (string) config("services.{$provider}.model"),
            ];
        }

        $envKey = config("services.{$provider}.api_key");
        if (! empty($envKey)) {
            return [
                'api_key' => (string) $envKey,
                'model' => (string) config("services.{$provider}.model"),
            ];
        }

        $label = ProviderCredential::PROVIDERS[$provider]['name'] ?? $provider;
        throw new RuntimeException("Credential {$label} belum dikonfigurasi. Simpan API key di Pengaturan → Integrations atau .env server.");
    }

    private function callGemini(string $apiKey, string $model, string $prompt): string
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            urlencode($model)
        );

        try {
            $response = Http::timeout(45)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($url, [
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'responseMimeType' => 'application/json',
                    ],
                ])
                ->throw();
        } catch (RequestException $e) {
            $status = $e->response?->status();
            throw new RuntimeException($this->formatHttpError('Google Gemini', $status));
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Respons Google Gemini kosong atau tidak valid.');
        }

        return $text;
    }

    private function callOpenAi(string $apiKey, string $model, string $prompt): string
    {
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        try {
            $response = Http::timeout(45)
                ->withToken($apiKey)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'temperature' => 0.7,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an expert social media strategist. Always respond with valid JSON matching the requested schema.',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ])
                ->throw();
        } catch (RequestException $e) {
            $status = $e->response?->status();
            throw new RuntimeException($this->formatHttpError('OpenAI', $status));
        }

        $text = data_get($response->json(), 'choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Respons OpenAI kosong atau tidak valid.');
        }

        return $text;
    }

    private function formatHttpError(string $providerName, ?int $status): string
    {
        return match ($status) {
            401, 403 => "API key {$providerName} ditolak (HTTP {$status}). Periksa kembali credential di Pengaturan → Integrations.",
            429 => "Kuota atau rate limit {$providerName} tercapai (HTTP 429). Coba lagi beberapa saat atau gunakan provider lain.",
            default => "Gagal menghubungi {$providerName}".($status ? " (HTTP {$status})" : '').'. Draft input Anda tetap aman.',
        };
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function buildPrompt(Brand $brand, array $input): string
    {
        $platformLabels = collect($input['platforms'])
            ->map(fn (string $p) => $p.' ('.(SocialAccount::PLATFORMS[$p] ?? $p).')')
            ->implode(', ');

        $brandContext = [
            'brand_name' => $brand->name,
            'description' => $brand->description,
            'tone_of_voice' => $brand->tone_of_voice,
            'target_audience' => $brand->target_audience,
            'content_pillars' => $brand->content_pillars ?? [],
            'default_hashtags' => $brand->default_hashtags ?? [],
            'default_cta' => $brand->default_cta,
        ];

        $brief = [
            'topic' => $input['topic'],
            'product' => $input['product'] ?? null,
            'objective' => $input['objective'] ?? null,
            'pillar' => $input['pillar'] ?? null,
            'language' => $input['language'] === 'en' ? 'English' : 'Bahasa Indonesia',
            'tone' => ($input['tone'] ?? null) ?: $brand->tone_of_voice,
            'platforms' => $input['platforms'],
            'notes' => $input['notes'] ?? null,
        ];

        $brandJson = json_encode($brandContext, JSON_UNESCAPED_UNICODE);
        $briefJson = json_encode($brief, JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
Buatkan konten sosial media terstruktur untuk brand berikut.
Brand Guidelines: {$brandJson}
Brief Konten: {$briefJson}
Platform Target: {$platformLabels}

Kembalikan HANYA JSON valid dengan struktur persis berikut:
{
  "title": "Judul singkat internal maksimal 120 karakter",
  "hook": "Kalimat pembuka / hook yang kuat",
  "caption": "Caption utama yang relevan dengan brand",
  "hashtags": ["#tag1", "#tag2"],
  "cta": "Call to action yang jelas",
  "image_prompt": "Prompt visual detail untuk desainer / AI image generator",
  "video_script": "Skrip video pendek (Hook - Body - CTA)",
  "variants": {
    "<platform_key>": {
      "caption": "Caption yang disesuaikan karakter platform tersebut",
      "hashtags": ["#tag1", "#tag2"],
      "cta": "CTA spesifik platform"
    }
  }
}
Pastikan setiap key pada "variants" sesuai persis dengan daftar platforms: {$briefJson}.
PROMPT;
    }

    /**
     * @param  array<int, string>  $platforms
     * @return array<string, mixed>
     */
    private function normalizeOutput(string $rawText, array $platforms): array
    {
        $clean = trim($rawText);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean, $matches)) {
            $clean = $matches[1];
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Format output AI tidak dapat dibaca sebagai JSON.');
        }

        $normalizeTags = function ($tags): array {
            if (! is_array($tags)) {
                return [];
            }

            return array_values(array_filter(array_map(
                fn ($t) => is_string($t) ? trim($t) : '',
                $tags
            ), fn (string $t) => $t !== ''));
        };

        $variants = [];
        $rawVariants = is_array($decoded['variants'] ?? null) ? $decoded['variants'] : [];
        foreach ($platforms as $platform) {
            $v = is_array($rawVariants[$platform] ?? null) ? $rawVariants[$platform] : [];
            $variants[$platform] = [
                'caption' => (string) ($v['caption'] ?? $decoded['caption'] ?? ''),
                'hashtags' => $normalizeTags($v['hashtags'] ?? $decoded['hashtags'] ?? []),
                'cta' => (string) ($v['cta'] ?? $decoded['cta'] ?? ''),
            ];
        }

        return [
            'title' => mb_substr((string) ($decoded['title'] ?? 'Draft Konten AI'), 0, 180),
            'hook' => (string) ($decoded['hook'] ?? ''),
            'caption' => (string) ($decoded['caption'] ?? ''),
            'hashtags' => $normalizeTags($decoded['hashtags'] ?? []),
            'cta' => (string) ($decoded['cta'] ?? ''),
            'image_prompt' => (string) ($decoded['image_prompt'] ?? ''),
            'video_script' => (string) ($decoded['video_script'] ?? ''),
            'variants' => $variants,
        ];
    }
}
