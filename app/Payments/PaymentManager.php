<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentDriver;

class PaymentManager
{
    /** @return array<string, PaymentDriver> keyed by driver key */
    public function drivers(): array
    {
        $drivers = [];
        foreach (config('payments.drivers', []) as $class) {
            $driver = app($class);
            $drivers[$driver->key()] = $driver;
        }

        return $drivers;
    }

    public function driver(string $key): ?PaymentDriver
    {
        return $this->drivers()[$key] ?? null;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->drivers());
    }
}
