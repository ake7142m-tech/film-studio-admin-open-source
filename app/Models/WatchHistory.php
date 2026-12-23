<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchHistory extends Model
{
    protected $fillable = ['member_id', 'movie_id', 'episode_id', 'progress_seconds', 'duration_seconds', 'watched_at'];

    protected function casts(): array
    {
        return ['watched_at' => 'datetime', 'progress_seconds' => 'integer', 'duration_seconds' => 'integer'];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }
}
