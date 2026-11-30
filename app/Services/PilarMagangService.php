<?php

namespace App\Services;

use App\Models\EvaluationLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PilarMagangService
{
    protected string $apiKey;
    protected string $model;
    protected string $activeModel;
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
    protected string $promptVersion = 'v1';

    public function __construct()
    {
        @set_time_limit(300);

        $rawKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY', '');
        $rawModel = config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-3.8-flash');

        $this->apiKey = trim((string) $rawKey, " \t\n\r\0\x0B\"'");
        $this->model = trim((string) $rawModel, " \t\n\r\0\x0B\"'") ?: 'gemini-3.8-flash';
        $this->activeModel = $this->model;
    }

    /**
     * FITUR 1: AI Reviewer CV & Cover Letter (Gemini Vision Asli)
     */
    public function processCvReview(string $imagePath, string $jobDescription): array
    {
        try {
            $fullPath = storage_path('app/public/' . ltrim($imagePath, '/'));
            if (!file_exists($fullPath)) {
                $fullPath = storage_path('app/' . ltrim($imagePath, '/'));
            }
            if (!file_exists($fullPath)) {
                throw new RuntimeException('File gambar CV tidak ditemukan di penyimpanan.');
            }

            $preparedImage = $this->prepareImageForVision($fullPath);
            $base64Image = $preparedImage['base64'];
            $mimeType = $preparedImage['mimeType'];

            // TAHAP 1: Vision membaca gambar CV ke JSON
            $promptExtract = $this->renderPrompt('cv_extract.txt', []);
            $step1 = $this->callJsonWithGuardrail(
                fitur: 'review_cv',
                stepName: 'step_1_vision_extract_cv',
                prompt: $promptExtract,
                requiredKeys: ['nama', 'pendidikan', 'pengalaman', 'skills'],
                base64Image: $base64Image,
                mimeType: $mimeType
            );

            if (!$step1['ok']) {
                return $this->formatResponse(
                    'ERROR',
                    $step1['raw'],
                    null,
                    'Gagal mengekstrak struktur JSON dari gambar CV: ' . $step1['raw']
                );
            }

            // TAHAP 2: Grounding JSON CV terhadap Job Desc dengan Persona HRD
            $promptReview = $this->renderPrompt('cv_review.txt', [
                'data_cv_json' => json_encode($step1['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'job_description' => trim($jobDescription),
            ]);

            $step2 = $this->callJsonWithGuardrail(
                fitur: 'review_cv',
                stepName: 'step_2_grounding_review_cv',
                prompt: $promptReview,
                requiredKeys: ['skor', 'ringkasan_kecocokan', 'saran']
            );

            if (!$step2['ok']) {
                return $this->formatResponse(
                    'ERROR',
                    $step1['raw'],
                    $step1['data'],
                    'Ekstraksi CV berhasil, tetapi penyusunan skor & saran gagal: ' . $step2['raw']
                );
            }

            $skor = max(0, min(100, (int) ($step2['data']['skor'] ?? 0)));
            $ringkasan = (string) ($step2['data']['ringkasan_kecocokan'] ?? '-');
            $saranList = is_array($step2['data']['saran'] ?? null) ? $step2['data']['saran'] : [];
            $saranText = !empty($saranList)
                ? implode("\n- ", array_map('strval', $saranList))
                : 'Tidak ada saran tambahan.';

            $catatan = "Skor Kecocokan ATS: {$skor}%\nRingkasan: {$ringkasan}\nSaran Perbaikan:\n- {$saranText}";

            return $this->formatResponse('VALID', $step1['raw'], $step1['data'], $catatan);
        } catch (Throwable $e) {
            Log::error('PilarMagang CV Review Error: ' . $e->getMessage());
            return $this->formatResponse('ERROR', null, null, 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    /**
     * FITUR 2: AI Klasifikasi Email / Pesan HRD (Gemini Asli)
     */
    public function processEmailCheck(string $emailText): array
    {
        try {
            $cleanEmail = trim($emailText);

            // TAHAP 1: Ekstraksi perusahaan, posisi, dan tindakan
            $promptExtract = $this->renderPrompt('email_extract.txt', [
                'teks_email' => $cleanEmail,
            ]);

            $step1 = $this->callJsonWithGuardrail(
                fitur: 'cek_email',
                stepName: 'step_1_extract_email',
                prompt: $promptExtract,
                requiredKeys: ['perusahaan', 'posisi', 'tindakan']
            );

            if (!$step1['ok']) {
                return $this->formatResponse(
                    'ERROR',
                    $cleanEmail,
                    null,
                    'Gagal mengekstrak informasi kunci dari email: ' . $step1['raw']
                );
            }

            // TAHAP 2: Klasifikasi niat email (ASLI / PENOLAKAN / SCAM)
            $promptClassify = $this->renderPrompt('email_classify.txt', [
                'teks_email' => $cleanEmail,
                'ekstraksi_json' => json_encode($step1['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ]);

            $step2 = $this->callJsonWithGuardrail(
                fitur: 'cek_email',
                stepName: 'step_2_classify_email_intent',
                prompt: $promptClassify,
                requiredKeys: ['kategori', 'alasan']
            );

            if (!$step2['ok']) {
                return $this->formatResponse(
                    'ERROR',
                    $cleanEmail,
                    $step1['data'],
                    'Gagal menganalisis kategori email HRD: ' . $step2['raw']
                );
            }

            $kategori = strtoupper(trim((string) ($step2['data']['kategori'] ?? 'SCAM')));
            $alasan = (string) ($step2['data']['alasan'] ?? 'Tidak ada penjelasan.');

            $status = match ($kategori) {
                'ASLI' => 'VALID',
                'PENOLAKAN' => 'INVALID',
                default => 'SCAM',
            };

            $catatan = "Kategori: {$kategori}\nAlasan: {$alasan}";

            return $this->formatResponse($status, $cleanEmail, $step1['data'], $catatan);
        } catch (Throwable $e) {
            Log::error('PilarMagang Email Check Error: ' . $e->getMessage());
            return $this->formatResponse('ERROR', $emailText, null, 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    /**
     * Kompres gambar CV di memori agar upload Vision cepat dan tidak timeout.
     */
    protected function prepareImageForVision(string $fullPath): array
    {
        $rawBytes = (string) file_get_contents($fullPath);
        $mimeType = mime_content_type($fullPath) ?: 'image/jpeg';

        if (
            strlen($rawBytes) > 350 * 1024
            && function_exists('imagecreatefromstring')
            && function_exists('imagejpeg')
        ) {
            try {
                $img = @imagecreatefromstring($rawBytes);
                if ($img !== false) {
                    $width = imagesx($img);
                    if ($width > 1280 && function_exists('imagescale')) {
                        $scaled = @imagescale($img, 1280);
                        if ($scaled !== false) {
                            imagedestroy($img);
                            $img = $scaled;
                        }
                    }

                    ob_start();
                    imagejpeg($img, null, 82);
                    $compressed = ob_get_clean();
                    imagedestroy($img);

                    if (is_string($compressed) && $compressed !== '') {
                        return [
                            'base64' => base64_encode($compressed),
                            'mimeType' => 'image/jpeg',
                        ];
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Kompresi gambar CV dilewati: ' . $e->getMessage());
            }
        }

        return [
            'base64' => base64_encode($rawBytes),
            'mimeType' => $mimeType,
        ];
    }

    protected function renderPrompt(string $filename, array $variables): string
    {
        $path = resource_path("prompts/{$this->promptVersion}/{$filename}");
        if (!file_exists($path)) {
            throw new RuntimeException("File template prompt tidak ditemukan: {$path}");
        }

        $template = (string) file_get_contents($path);

        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', (string) $value, $template);
        }

        if (preg_match('/\{\{[a-zA-Z0-9_]+\}\}/', $template, $match)) {
            throw new RuntimeException("Variabel template belum terisi: {$match[0]}");
        }

        return $template;
    }

    protected function callJsonWithGuardrail(
        string $fitur,
        string $stepName,
        string $prompt,
        array $requiredKeys,
        ?string $base64Image = null,
        string $mimeType = 'image/jpeg'
    ): array {
        $cacheFingerprint = $prompt . ($base64Image ? hash('sha256', $base64Image) : '');
        $cacheKey = "pilarmagang:{$this->promptVersion}:{$this->model}:{$stepName}:" . hash('sha256', $cacheFingerprint);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $this->recordLog($fitur, $stepName, true, 0, true, 0, $prompt, (string) json_encode($cached), 'Cache hit');
            return ['ok' => true, 'data' => $cached, 'raw' => (string) json_encode($cached)];
        }

        $startTime = microtime(true);
        $lastRaw = '';
        $retryCount = 0;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $retryCount = $attempt - 1;
            $activePrompt = $attempt === 1
                ? $prompt
                : $prompt . "\n\nPERINGATAN FORMAT: Keluaran sebelumnya tidak memenuhi skema JSON wajib ("
                    . implode(', ', $requiredKeys)
                    . "). Kembalikan HANYA objek JSON murni yang valid.";

            try {
                $raw = $this->callGemini($activePrompt, $base64Image, $mimeType);
                $lastRaw = $raw;

                $decoded = $this->decodeJsonObject($raw);

                if (is_array($decoded) && $this->hasRequiredKeys($decoded, $requiredKeys)) {
                    $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
                    Cache::put($cacheKey, $decoded, now()->addHours(12));
                    $this->recordLog($fitur, $stepName, true, $retryCount, false, $latencyMs, $activePrompt, $raw, 'OK');

                    return ['ok' => true, 'data' => $decoded, 'raw' => $raw];
                }
            } catch (Throwable $e) {
                $lastRaw = $e->getMessage();
                Log::warning("PilarMagang [{$fitur}:{$stepName}] percobaan {$attempt} gagal: " . $e->getMessage());
            }
        }

        $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
        $this->recordLog($fitur, $stepName, false, $retryCount, false, $latencyMs, $prompt, $lastRaw, 'Validasi skema JSON gagal');

        return ['ok' => false, 'data' => null, 'raw' => $lastRaw];
    }

    protected function decodeJsonObject(string $raw): ?array
    {
        $cleaned = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($raw)));
        $decoded = json_decode($cleaned, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{[\s\S]*\}/', $cleaned, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Ambil daftar model yang benar-benar tersedia untuk API key ini (hindari 404).
     */
    protected function getAvailableCandidateModels(): array
    {
        $cacheKey = 'pilarmagang:models:' . hash('sha256', $this->apiKey);

        $discovered = Cache::remember($cacheKey, now()->addHours(6), function () {
            try {
                $http = Http::connectTimeout(10)->timeout(15)->withHeaders([
                    'x-goog-api-key' => $this->apiKey,
                ]);
                if (app()->isLocal()) {
                    $http = $http->withoutVerifying();
                }

                $res = $http->get($this->baseUrl);
                if (!$res->successful()) {
                    return [];
                }

                $models = $res->json('models', []);
                $valid = [];

                foreach ($models as $item) {
                    $name = (string) ($item['name'] ?? '');
                    $methods = (array) ($item['supportedGenerationMethods'] ?? []);

                    if (!in_array('generateContent', $methods, true)) {
                        continue;
                    }

                    $shortName = preg_replace('/^models\//', '', $name);
                    if (
                        str_starts_with($shortName, 'gemini-')
                        && !preg_match('/(embedding|imagen|veo|aqa|tts|robotics|computer-use)/i', $shortName)
                    ) {
                        $valid[] = $shortName;
                    }
                }

                return $valid;
            } catch (Throwable $e) {
                return [];
            }
        });

        return array_values(array_unique(array_merge([$this->model], $discovered)));
    }

    protected function callGemini(string $prompt, ?string $base64Image = null, string $mimeType = 'image/jpeg'): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY masih kosong. Pastikan file .env utama di folder proyek sudah diisi dan server di-restart.');
        }

        $parts = [['text' => $prompt]];

        if ($base64Image) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mimeType,
                    'data' => $base64Image,
                ],
            ];
        }

        $payload = [
            'contents' => [['parts' => $parts]],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json',
            ],
        ];

        $candidateModels = $this->getAvailableCandidateModels();
        $lastError = null;

        foreach ($candidateModels as $index => $candidateModel) {
            $maxTries = $index === 0 ? 3 : 1;

            for ($try = 1; $try <= $maxTries; $try++) {
                try {
                    $http = Http::connectTimeout(20)->timeout(90)->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-goog-api-key' => $this->apiKey,
                    ]);

                    if (app()->isLocal()) {
                        $http = $http->withoutVerifying();
                    }

                    $url = "{$this->baseUrl}/{$candidateModel}:generateContent";
                    $response = $http->post($url, $payload);

                    if ($response->successful()) {
                        $text = $response->json('candidates.0.content.parts.0.text');
                        if (is_string($text) && trim($text) !== '') {
                            $this->activeModel = $candidateModel;
                            return $text;
                        }
                    }

                    $status = $response->status();
                    $lastError = 'API Error (' . $status . '): ' . $response->body();
                    Log::warning("PilarMagang Gemini [{$candidateModel}] percobaan {$try} gagal ({$status})");

                    if (in_array($status, [429, 500, 502, 503, 504], true)) {
                        if ($try < $maxTries) {
                            sleep($try * 4);
                            continue;
                        }
                        break;
                    }

                    if ($status === 404) {
                        break;
                    }

                    throw new RuntimeException($lastError);
                } catch (RuntimeException $e) {
                    throw $e;
                } catch (Throwable $e) {
                    $lastError = 'Koneksi timeout ke server Gemini: ' . $e->getMessage();
                    Log::warning("PilarMagang Gemini [{$candidateModel}] percobaan {$try} timeout: " . $e->getMessage());

                    if ($try < $maxTries) {
                        sleep(3);
                        continue;
                    }
                    break;
                }
            }
        }

        if (str_contains((string) $lastError, '503') || str_contains((string) $lastError, 'UNAVAILABLE')) {
            throw new RuntimeException('Server model Gemini (gemini-3.8-flash) sedang padat sementara dari pihak Google (503 High Demand). Tunggu 1–2 menit lalu klik Proses AI kembali.');
        }

        throw new RuntimeException($lastError ?? 'Gagal menghubungi server Gemini.');
    }

    protected function hasRequiredKeys(array $data, array $requiredKeys): bool
    {
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                return false;
            }
        }

        return true;
    }

    protected function recordLog(
        string $fitur,
        string $stepName,
        bool $isValid,
        int $retryCount,
        bool $cacheHit,
        int $latencyMs,
        string $inputText,
        string $outputText,
        string $notes
    ): void {
        try {
            $inTokens = $cacheHit ? 0 : (int) ceil(mb_strlen($inputText) / 4);
            $outTokens = $cacheHit ? 0 : (int) ceil(mb_strlen($outputText) / 4);
            $costEst = (($inTokens / 1_000_000) * 0.15) + (($outTokens / 1_000_000) * 0.60);

            EvaluationLog::create([
                'fitur' => $fitur,
                'step_name' => $stepName,
                'prompt_version' => $this->promptVersion,
                'model_name' => $this->activeModel,
                'is_valid_schema' => $isValid,
                'retry_count' => $retryCount,
                'cache_hit' => $cacheHit,
                'latency_ms' => $latencyMs,
                'input_tokens_est' => $inTokens,
                'output_tokens_est' => $outTokens,
                'cost_usd_est' => $costEst,
                'notes' => mb_substr($notes, 0, 500),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menyimpan EvaluationLog: ' . $e->getMessage());
        }
    }

    protected function formatResponse(string $status, ?string $rawText, ?array $extractedData, string $catatan): array
    {
        return [
            'status' => $status,
            'raw_text' => $rawText,
            'extracted_json' => $extractedData,
            'catatan' => $catatan,
        ];
    }
}