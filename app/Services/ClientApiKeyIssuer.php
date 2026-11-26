<?php

namespace App\Services;

use App\Models\ClientApiKey;
use App\Models\ClientApplication;
use Illuminate\Support\Str;

class ClientApiKeyIssuer
{
    /** @return array{model: ClientApiKey, plaintext: string} */
    public function issue(ClientApplication $client, string $name = 'Primary'): array
    {
        $plaintext = 'film_live_'.Str::random(64);
        $model = $client->apiKeys()->create([
            'name' => $name,
            'key_prefix' => substr($plaintext, 0, 16),
            'key_hash' => hash('sha256', $plaintext),
        ]);

        return ['model' => $model, 'plaintext' => $plaintext];
    }
}
