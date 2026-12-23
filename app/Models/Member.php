<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use Notifiable;

    // `coins` and `is_banned` are intentionally NOT mass-assignable:
    // coins change only through App\Services\CoinLedger, bans through the admin action.
    protected $fillable = ['name', 'lastname', 'birthday', 'gender', 'address', 'bank_account', 'bank_code', 'email', 'phone', 'username', 'password', 'trial_ends_at'];

    protected $hidden = ['password'];

    protected $rememberTokenName = 'remember_token';

    protected function casts(): array
    {
        return [
            'birthday' => 'date:Y-m-d',
            'password' => 'hashed',
            'coins' => 'integer',
            'is_banned' => 'boolean',
            'trial_ends_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
        ];
    }

    public function coinTransactions(): HasMany
    {
        return $this->hasMany(CoinTransaction::class);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(MovieFavorite::class);
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function canWatch(): bool
    {
        if ($this->is_banned) {
            return false;
        }

        $now = now();

        return ($this->trial_ends_at && $this->trial_ends_at->isFuture())
            || ($this->subscription_expires_at && $this->subscription_expires_at->isFuture());
    }
}
