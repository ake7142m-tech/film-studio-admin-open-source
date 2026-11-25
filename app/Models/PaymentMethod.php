<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['driver', 'name', 'description', 'is_active', 'sort_order', 'config'];

    protected $hidden = ['config'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'encrypted:array', // needs APP_KEY; keys stored encrypted at rest
        ];
    }
}
