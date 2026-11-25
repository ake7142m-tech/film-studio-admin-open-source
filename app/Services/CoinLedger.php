<?php

namespace App\Services;

use App\Models\CoinTransaction;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes a member's coin balance.
 * Row-locked inside a transaction so concurrent requests cannot overspend or lose updates.
 */
class CoinLedger
{
    /**
     * @param  int  $amount  positive = credit, negative = debit
     *
     * @throws \DomainException when the balance would go below zero
     */
    public function adjust(Member $member, int $amount, string $description, string $type = 'admin_adjust', ?int $adminId = null): CoinTransaction
    {
        if ($amount === 0) {
            throw new \InvalidArgumentException('Amount must not be zero.');
        }

        return DB::transaction(function () use ($member, $amount, $description, $type, $adminId) {
            $locked = Member::whereKey($member->getKey())->lockForUpdate()->firstOrFail();

            $balance = $locked->coins + $amount;
            if ($balance < 0) {
                throw new \DomainException('ยอดเหรียญไม่พอสำหรับรายการนี้');
            }

            $locked->coins = $balance;
            $locked->save();

            return $locked->coinTransactions()->create([
                'amount' => $amount,
                'balance_after' => $balance,
                'type' => $type,
                'description' => $description,
                'admin_id' => $adminId,
            ]);
        });
    }
}
