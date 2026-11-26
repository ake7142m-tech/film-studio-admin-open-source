<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiUsageLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'client_application_id', 'client_api_key_id', 'request_id', 'method', 'path',
        'status_code', 'response_time_ms', 'ip_address', 'user_agent', 'created_at',
    ];

    protected $hidden = ['client_api_key_id'];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'response_time_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function clientApplication(): BelongsTo
    {
        return $this->belongsTo(ClientApplication::class);
    }
}
