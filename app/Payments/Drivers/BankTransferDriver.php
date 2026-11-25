<?php

namespace App\Payments\Drivers;

use App\Payments\Contracts\PaymentDriver;

/** Plain bank transfer: the storefront shows the account details and the customer sends a slip. */
class BankTransferDriver implements PaymentDriver
{
    public function key(): string
    {
        return 'bank_transfer';
    }

    public function label(): string
    {
        return 'โอนผ่านบัญชีธนาคาร';
    }

    public function fields(): array
    {
        return [
            'bank_name' => ['label' => 'ธนาคาร', 'type' => 'text', 'rules' => ['required', 'max:100']],
            'account_no' => ['label' => 'เลขบัญชี', 'type' => 'text', 'rules' => ['required', 'max:30']],
            'account_name' => ['label' => 'ชื่อบัญชี', 'type' => 'text', 'rules' => ['required', 'max:100']],
            'note' => ['label' => 'ข้อความถึงลูกค้า (ไม่บังคับ)', 'type' => 'textarea', 'rules' => ['nullable', 'max:255']],
        ];
    }

    public function instructions(array $config, float $amount, ?string $reference = null): array
    {
        return [
            'type' => 'bank',
            'bank_name' => $config['bank_name'] ?? null,
            'account_no' => $config['account_no'] ?? null,
            'account_name' => $config['account_name'] ?? null,
            'note' => $config['note'] ?? null,
            'amount' => round($amount, 2),
            'reference' => $reference,
        ];
    }
}
