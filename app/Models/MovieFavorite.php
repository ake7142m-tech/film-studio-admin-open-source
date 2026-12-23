<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovieFavorite extends Model
{
    protected $fillable = ['member_id', 'movie_id'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }
}
