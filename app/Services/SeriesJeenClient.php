<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SeriesJeenClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int $timeout = 20,
    ) {
    }

    public function platforms(): array
    {
        return $this->json('api/platforms');
    }

    public function dramas(int $platformId, array $query = []): array
    {
        return $this->json("api/platforms/{$platformId}/dramas", $query);
    }

    public function drama(string $dramaId): array
    {
        return $this->json('api/dramas/'.rawurlencode($dramaId));
    }

    public function episodes(string $dramaId, array $query = []): array
    {
        return $this->json('api/dramas/'.rawurlencode($dramaId).'/episodes', $query);
    }

    private function json(string $path, array $query = []): array
    {
        $response = $this->request($path, $query);
        $payload = $response->json();

        if (!is_array($payload)) {
            throw new RuntimeException('SeriesJeen API returned an invalid JSON response.');
        }

        return $payload;
    }

    private function request(string $path, array $query = []): Response
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('SeriesJeen API key is not configured on the server.');
        }

        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'X-API-Key' => $this->apiKey,
                'Authorization' => 'Bearer '.$this->apiKey,
            ])
            ->get(rtrim($this->baseUrl, '/').'/'.ltrim($path, '/'), $query);

        if (!$response->successful()) {
            throw new RuntimeException('SeriesJeen API returned HTTP '.$response->status().'.');
        }

        return $response;
    }
}
