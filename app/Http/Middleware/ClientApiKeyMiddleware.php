<?php

namespace App\Http\Middleware;

use App\Models\ApiUsageLog;
use App\Models\ClientApiKey;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class ClientApiKeyMiddleware
{
    public function __construct(private readonly RateLimiter $rateLimiter)
    {
    }

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $startedAt = microtime(true);
        $token = $this->tokenFrom($request);
        $key = $token !== ''
            ? ClientApiKey::with('clientApplication')->where('key_hash', hash('sha256', $token))->first()
            : null;

        if (!$key || !$key->isUsable()) {
            return $this->finish(
                $request,
                $this->json($request, ['message' => 'Invalid API key'], 401),
                $startedAt,
                $key,
            );
        }

        $client = $key->clientApplication;
        $limit = max(1, (int) $client->rate_limit_per_minute);
        $signature = 'client-api:'.$client->id.':'.now()->format('YmdHi');
        $used = $this->rateLimiter->increment($signature, 60);
        if ($used > $limit) {
            $response = $this->finish(
                $request,
                $this->json($request, ['message' => 'Rate limit exceeded'], 429)
                    ->header('Retry-After', max(1, $this->rateLimiter->availableIn($signature)))
                    ->header('X-RateLimit-Limit', $limit)
                    ->header('X-RateLimit-Remaining', 0),
                $startedAt,
                $key,
            );
            return $response;
        }

        $request->attributes->set('client_application', $client);
        $request->attributes->set('client_api_key', $key);

        if (!$key->last_used_at || $key->last_used_at->diffInSeconds(now()) >= 60) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $response = $next($request);
        $remaining = max(0, $limit - $used);
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $this->finish($request, $response, $startedAt, $key);
    }

    private function tokenFrom(Request $request): string
    {
        $apiKey = trim((string) $request->header('X-API-Key', ''));
        if ($apiKey !== '') {
            return $apiKey;
        }

        $authorization = trim((string) $request->header('Authorization', ''));
        return str_starts_with(strtolower($authorization), 'bearer ')
            ? trim(substr($authorization, 7))
            : '';
    }

    private function finish(Request $request, SymfonyResponse $response, float $startedAt, ?ClientApiKey $key): SymfonyResponse
    {
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $response->headers->set('Cache-Control', 'no-store');

        try {
            ApiUsageLog::create([
                'client_application_id' => $key?->client_application_id,
                'client_api_key_id' => $key?->id,
                'request_id' => (string) ($request->header('X-Request-ID') ?: Str::uuid()),
                'method' => $request->method(),
                'path' => substr('/'.ltrim($request->path(), '/'), 0, 1024),
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]);
        } catch (Throwable) {
            // Usage logging must never turn an otherwise valid API response into a 500.
        }

        return $response;
    }

    private function json(Request $request, array $payload, int $status): SymfonyResponse
    {
        if ($request->is('api/v1/public/*')) {
            $payload = ['version' => 'v1', ...$payload];
        }

        return response()->json($payload, $status);
    }
}
