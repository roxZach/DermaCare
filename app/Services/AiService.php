<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Talks to the Python AI Engine (FastAPI service in the /ai-service folder).
 * Every method returns an array with an 'ok' key so callers can handle the
 * "AI Engine unavailable" case (alternative flow 3a in the use case specification).
 *
 * High availability:
 *  - AI_SERVICE_URL is the main engine (e.g. a cloud deployment such as Hugging Face Spaces / Render).
 *  - AI_SERVICE_FALLBACK_URLS is an optional comma-separated list of backups (e.g. a second cloud
 *    host and/or http://127.0.0.1:8001 on the clinic PC). They are tried in order when one is down.
 *  - The last engine that answered is remembered, and a dead one is skipped for a minute,
 *    so a down engine does not slow every request.
 *  - AI_SERVICE_KEY is sent as the X-API-Key header so a public cloud engine can't be used by others.
 */
class AiService
{
    /** @var string[] */
    private array $urls;
    private int $timeout;
    private int $connectTimeout;
    private ?string $key;

    public function __construct()
    {
        $urls = array_merge(
            [(string) config('services.ai.url')],
            explode(',', (string) config('services.ai.fallback_urls', ''))
        );
        $this->urls = array_values(array_unique(array_filter(array_map(fn ($u) => rtrim(trim($u), '/'), $urls))));
        $this->timeout = (int) config('services.ai.timeout', 60);
        $this->connectTimeout = (int) config('services.ai.connect_timeout', 5);
        $this->key = config('services.ai.key') ?: null;
    }

    public function health(): array
    {
        $errors = [];
        foreach ($this->orderedUrls() as $url) {
            try {
                $r = $this->http(10)->get($url . '/health');
                if ($r->successful()) {
                    $this->markGood($url);
                    return ['ok' => true, 'url' => $url] + ($r->json() ?? []);
                }
                $errors[] = "$url: HTTP " . $r->status();
            } catch (Throwable $e) {
                $errors[] = "$url: not reachable";
            }
            $this->markDown($url);
        }
        return ['ok' => false, 'error' => 'AI Engine is not reachable (' . implode('; ', $errors) . ')'];
    }

    /** Status of every configured engine, for the admin page and `php artisan ai:status`. */
    public function statusAll(): array
    {
        return array_map(function ($url) {
            $t = microtime(true);
            try {
                $r = $this->http(10)->get($url . '/health');
                return ['url' => $url, 'ok' => $r->successful(), 'ms' => (int) ((microtime(true) - $t) * 1000),
                    'model' => $r->json('model.version'), 'trained' => (bool) $r->json('model.trained'),
                    'chatbot' => $r->json('chatbot.count')];
            } catch (Throwable $e) {
                return ['url' => $url, 'ok' => false, 'ms' => null, 'model' => null, 'trained' => false, 'chatbot' => null];
            }
        }, $this->urls);
    }

    /** Image quality check only (used when patients upload photos). */
    public function quality(string $storagePath): array
    {
        return $this->postImage('/quality', $storagePath);
    }

    /** Full analysis: quality check, preprocessing, classification and risk level. */
    public function analyze(string $storagePath): array
    {
        return $this->postImage('/analyze', $storagePath);
    }

    /** Grad-CAM explanation heatmap (returned as base64 PNG). */
    public function gradcam(string $storagePath): array
    {
        return $this->postImage('/gradcam', $storagePath);
    }

    public function reloadModel(string $fileName): array
    {
        return $this->postJson('/model/reload', ['file_name' => $fileName]);
    }

    public function uploadModel(string $absolutePath, string $fileName): array
    {
        return $this->send(fn (PendingRequest $h, string $url) => $h->timeout(300)
            ->attach('file', fopen($absolutePath, 'r'), $fileName)
            ->post($url . '/model/upload'));
    }

    public function chatAsk(string $question): array
    {
        return $this->postJson('/chatbot/ask', ['question' => $question], 15);
    }

    public function chatRebuild(array $faqs): array
    {
        return $this->postJson('/chatbot/rebuild', ['faqs' => $faqs], 120);
    }

    // ------------------------------------------------------------------ helpers

    private function postImage(string $endpoint, string $storagePath): array
    {
        $abs = Storage::disk('local')->path($storagePath);
        return $this->send(fn (PendingRequest $h, string $url) => $h
            ->attach('file', fopen($abs, 'r'), basename($abs))   // re-opened for every engine we try
            ->post($url . $endpoint));
    }

    private function postJson(string $endpoint, array $data, ?int $timeout = null): array
    {
        return $this->send(fn (PendingRequest $h, string $url) => $h->acceptJson()->post($url . $endpoint, $data), $timeout);
    }

    /**
     * Try each engine in turn until one answers. Network errors and gateway errors (502/504, or a 503
     * from a sleeping cloud host) move on to the next engine; real answers from an engine are returned.
     */
    private function send(callable $call, ?int $timeout = null): array
    {
        $last = null;
        foreach ($this->orderedUrls() as $url) {
            try {
                $r = $call($this->http($timeout ?? $this->timeout), $url);
                $json = $r->json();
                $gateway = in_array($r->status(), [502, 504], true)
                    || ($r->status() === 503 && ! isset($json['detail']))
                    || ($r->successful() && ! is_array($json));  // HTML page from a proxy, not our engine
                if (! $gateway) {
                    $this->markGood($url);
                    return $this->wrap($r);
                }
                $last = new \RuntimeException("$url answered HTTP {$r->status()}");
            } catch (ConnectionException $e) {
                $last = $e;
            } catch (Throwable $e) {
                $last = $e;
            }
            Log::warning("AI Engine at $url failed: " . $last->getMessage());
            $this->markDown($url);
        }
        return $this->fail($last);
    }

    private function http(int $timeout): PendingRequest
    {
        $h = Http::timeout($timeout)->connectTimeout(min($this->connectTimeout, $timeout));
        return $this->key ? $h->withHeaders(['X-API-Key' => $this->key]) : $h;
    }

    /** Last engine that worked first; engines that failed in the last minute last. */
    private function orderedUrls(): array
    {
        $good = $this->cache(fn () => Cache::get('ai_engine.good'));
        $urls = $this->urls;
        usort($urls, function ($a, $b) use ($good) {
            $rank = fn ($u) => ($u === $good ? 0 : 1) + ($this->cache(fn () => Cache::has('ai_engine.down.' . md5($u))) ? 2 : 0);
            return $rank($a) <=> $rank($b);
        });
        return $urls;
    }

    private function markGood(string $url): void
    {
        $this->cache(function () use ($url) {
            Cache::put('ai_engine.good', $url, now()->addHour());
            Cache::forget('ai_engine.down.' . md5($url));
        });
    }

    private function markDown(string $url): void
    {
        $this->cache(fn () => Cache::put('ai_engine.down.' . md5($url), true, now()->addMinute()));
    }

    /** The cache only speeds things up, so a cache problem must never break an AI call. */
    private function cache(callable $fn)
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            return null;
        }
    }

    private function wrap($response): array
    {
        $json = $response->json() ?? [];
        if ($response->successful()) {
            return ['ok' => true] + $json;
        }
        if ($response->status() === 401) {
            return ['ok' => false, 'error' => 'The AI Engine rejected the API key. Check AI_SERVICE_KEY in .env matches DC_API_KEY on the engine.'];
        }
        return ['ok' => false, 'error' => $json['detail'] ?? ('AI Engine returned HTTP ' . $response->status())];
    }

    private function fail(?Throwable $e): array
    {
        Log::warning('All AI Engines failed: ' . ($e?->getMessage() ?? 'no engine configured'));
        return ['ok' => false, 'error' => 'The AI Engine is not available right now. You can continue without AI and retry later.'];
    }
}
