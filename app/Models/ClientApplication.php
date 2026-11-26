<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientApplication extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'website_url', 'rate_limit_per_minute', 'is_active'];

    protected function casts(): array
    {
        return [
            'rate_limit_per_minute' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ClientApiKey::class);
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(ApiUsageLog::class);
    }
}
