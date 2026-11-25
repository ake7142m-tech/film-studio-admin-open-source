<?php

namespace App\Payments\Contracts;

interface PaymentDriver
{
    /** Unique machine key, stored in payment_methods.driver (e.g. "promptpay"). */
    public function key(): string;

    /** Name shown in the admin driver dropdown. */
    public function label(): string;

    /**
     * Settings the admin must fill in for this driver.
     * name => ['label' => string, 'type' => 'text|password|textarea', 'rules' => array,
     *          'secret' => bool (never shown again after saving), 'help' => ?string]
     *
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array;

    /**
     * What the storefront needs to render a payment screen for $amount.
     * MUST NOT include secrets: this array is returned by the public API.
     *
     * @param  array<string, mixed>  $config  decrypted settings saved by the admin
     * @return array<string, mixed>           must contain a "type" key (e.g. "qr", "bank")
     */
    public function instructions(array $config, float $amount, ?string $reference = null): array;
}
