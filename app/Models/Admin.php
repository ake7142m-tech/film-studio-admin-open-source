<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $fillable = ['name', 'phone', 'username', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        // Plain text assigned here is hashed automatically (already-hashed values are kept).
        return ['password' => 'hashed'];
    }
}
