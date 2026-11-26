<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Movie extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'external_id', 'source_api', 'category_id', 'title', 'slug', 'overview', 'poster_path', 'backdrop_path',
        'release_date', 'duration_minutes', 'age_rating', 'language', 'trailer_url',
        'playback_url', 'episodes', 'status', 'is_featured', 'sort_order', 'views', 'published_at',
    ];

    protected $hidden = ['playback_url'];

    protected function casts(): array
    {
        return [
            'release_date' => 'date:Y-m-d',
            'published_at' => 'datetime',
            'duration_minutes' => 'integer',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'views' => 'integer',
            'episodes' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Movie $movie): void {
            if ($movie->status === 'published' && !$movie->published_at) {
                $movie->published_at = now();
            }
        });
    }
}
