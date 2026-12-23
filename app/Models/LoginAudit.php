<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginAudit extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_type', 'user_id', 'username_hash', 'successful', 'ip_address', 'user_agent', 'created_at'];

    protected function casts(): array
    {
        return ['successful' => 'boolean', 'created_at' => 'datetime'];
    }
}
