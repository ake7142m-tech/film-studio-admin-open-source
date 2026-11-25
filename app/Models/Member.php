<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    // `coins` and `is_banned` are intentionally NOT mass-assignable:
    // coins change only through App\Services\CoinLedger, bans through the admin action.
    protected $fillable = ['name', 'lastname', 'birthday', 'gender', 'address', 'bank_account', 'bank_code', 'email', 'phone', 'username', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'birthday' => 'date:Y-m-d',
            'password' => 'hashed',
            'coins' => 'integer',
            'is_banned' => 'boolean',
        ];
    }

    public function coinTransactions(): HasMany
    {
        return $this->hasMany(CoinTransaction::class);
    }
}
