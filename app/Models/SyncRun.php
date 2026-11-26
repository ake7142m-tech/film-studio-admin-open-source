<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncRun extends Model
{
    protected $fillable = [
        'type', 'status', 'triggered_by', 'items_total', 'items_succeeded',
        'items_failed', 'error_summary', 'meta', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'items_total' => 'integer',
            'items_succeeded' => 'integer',
            'items_failed' => 'integer',
            'meta' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
