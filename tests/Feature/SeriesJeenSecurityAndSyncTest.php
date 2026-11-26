<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Services\SeriesJeenSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeriesJeenSecurityAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_proxy_success_does_not_expose_upstream_api_key(): void
    {
        Http::fake([
            '*/api/platforms' => Http::response(['items' => [['id' => 1, 'name' => 'Demo']]], 200),
        ]);

        $response = $this->getJson('/api/platforms')->assertOk();
        $response->assertJsonPath('items.0.id', 1)->assertJsonMissing(['api_key' => 'testing-only-placeholder-not-production']);
        Http::assertSent(fn ($request): bool => $request->hasHeader('X-API-Key') && $request->hasHeader('Authorization'));
    }

    public function test_proxy_failure_is_safe_and_does_not_leak_upstream_response(): void
    {
        Http::fake(['*' => Http::response(['secret' => 'upstream-body'], 503)]);

        $this->getJson('/api/platforms')
            ->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonMissing(['secret' => 'upstream-body'])
            ->assertJsonMissing(['api_key' => 'testing-only-placeholder-not-production']);
    }

    public function test_media_refresh_is_idempotent_and_preserves_status(): void
    {
        config(['services.seriesjeen.base_url' => 'https://api-v2.seriesjeen.online']);
        Http::fake([
            '*/api/dramas/seriesjeen_42' => Http::response(['data' => ['poster' => 'https://cdn.example/poster.jpg']]),
            '*/api/dramas/seriesjeen_42/episodes' => Http::response(['episodes' => [[
                'episode' => 1,
                'parts' => [['part' => 1, 'of' => 1, 'url' => 'https://cdn.example/ep-1.m3u8']],
            ]]]),
        ]);
        $movie = Movie::create([
            'external_id' => 'seriesjeen_42',
            'source_api' => 'https://api-v2.seriesjeen.online',
            'title' => 'Refresh Me',
            'slug' => 'refresh-me',
            'status' => 'draft',
        ]);

        $first = app(SeriesJeenSyncService::class)->runWithLock(null, 'test');
        $second = app(SeriesJeenSyncService::class)->runWithLock(null, 'test');

        $movie->refresh();
        $this->assertSame('draft', $movie->status);
        $this->assertSame('https://cdn.example/poster.jpg', $movie->poster_path);
        $this->assertCount(1, $movie->episodes);
        $this->assertSame('completed', $first->status);
        $this->assertSame('completed', $second->status);
        $this->assertDatabaseCount('sync_runs', 2);
    }
}
