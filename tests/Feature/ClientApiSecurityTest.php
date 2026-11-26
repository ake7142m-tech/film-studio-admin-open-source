<?php

namespace Tests\Feature;

use App\Models\ClientApplication;
use App\Services\ClientApiKeyIssuer;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_v1_requires_client_key_and_returns_only_published_data(): void
    {
        $client = ClientApplication::create(['name' => 'Client Site', 'rate_limit_per_minute' => 10]);
        $issued = app(ClientApiKeyIssuer::class)->issue($client);
        $published = Movie::create(['title' => 'Public Series', 'slug' => 'public-series', 'status' => 'published']);
        Movie::create(['title' => 'Draft Series', 'slug' => 'draft-series', 'status' => 'draft']);
        Movie::create(['title' => 'Archived Series', 'slug' => 'archived-series', 'status' => 'archived']);

        $this->getJson('/api/v1/public/series')
            ->assertStatus(401)
            ->assertJsonPath('version', 'v1')
            ->assertJsonPath('message', 'Invalid API key');
        $this->getJson('/api/v1/public/series', ['X-API-Key' => $issued['plaintext']])
            ->assertOk()
            ->assertJsonPath('version', 'v1')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonMissing(['title' => 'Draft Series'])
            ->assertJsonMissing(['title' => 'Archived Series']);

        $this->assertDatabaseHas('client_api_keys', [
            'id' => $issued['model']->id,
            'key_hash' => hash('sha256', $issued['plaintext']),
        ]);
        $this->assertDatabaseMissing('client_api_keys', ['key_hash' => $issued['plaintext']]);
        $this->assertDatabaseHas('api_usage_logs', ['client_application_id' => $client->id, 'status_code' => 200]);
        $this->assertDatabaseHas('api_usage_logs', ['client_application_id' => null, 'status_code' => 401]);
        $this->assertDatabaseMissing('api_usage_logs', ['path' => $issued['plaintext']]);
    }

    public function test_rate_limit_is_per_client_and_revoke_blocks_key(): void
    {
        $client = ClientApplication::create(['name' => 'Limited Site', 'rate_limit_per_minute' => 1]);
        $issued = app(ClientApiKeyIssuer::class)->issue($client);

        $this->getJson('/api/v1/public/home', ['X-API-Key' => $issued['plaintext']])->assertOk();
        $this->getJson('/api/v1/public/home', ['X-API-Key' => $issued['plaintext']])
            ->assertStatus(429)
            ->assertJsonPath('version', 'v1')
            ->assertHeader('X-RateLimit-Limit', '1');

        $issued['model']->update(['revoked_at' => now()]);
        $this->getJson('/api/v1/public/home', ['X-API-Key' => $issued['plaintext']])
            ->assertStatus(401)
            ->assertJsonPath('version', 'v1');
        $this->assertDatabaseHas('api_usage_logs', ['client_application_id' => $client->id, 'status_code' => 401]);
    }
}
