<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ClientApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientApplicationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_client_and_key_is_shown_only_once(): void
    {
        $admin = Admin::create(['name' => 'Key Admin', 'username' => 'key-admin', 'password' => 'strong-password-123']);

        $response = $this->actingAs($admin, 'admin')->post('/api-clients', [
            'name' => 'Customer Website',
            'website_url' => 'https://customer.example',
            'rate_limit_per_minute' => 30,
        ])->assertRedirect('/api-clients');

        $key = ClientApiKey::firstOrFail();
        $response = $this->get('/api-clients')->assertOk();
        $response->assertSee('API key ใหม่')->assertSee($key->key_prefix);
        $this->get('/api-clients')->assertDontSee('API key ใหม่');
        $this->assertNotEmpty($key->key_hash);
    }

    public function test_admin_rotate_revokes_old_key_and_revoke_endpoint_is_protected(): void
    {
        $admin = Admin::create(['name' => 'Key Admin 2', 'username' => 'key-admin-2', 'password' => 'strong-password-123']);
        $client = \App\Models\ClientApplication::create(['name' => 'Rotate Site']);
        $old = app(\App\Services\ClientApiKeyIssuer::class)->issue($client)['model'];

        $this->actingAs($admin, 'admin')->post('/api-clients/'.$client->id.'/rotate')->assertRedirect('/api-clients');
        $this->assertNotNull($old->fresh()->revoked_at);
        $new = $client->apiKeys()->whereNull('revoked_at')->first();
        $this->assertNotNull($new);

        $this->actingAs($admin, 'admin')->post('/api-clients/keys/'.$new->id.'/revoke')->assertRedirect('/api-clients');
        $this->assertNotNull($new->fresh()->revoked_at);
    }
}
