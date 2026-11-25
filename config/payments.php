<?php

/*
| Register payment drivers here. To plug in your own gateway:
|   1. create a class implementing App\Payments\Contracts\PaymentDriver
|   2. add it to this list
| It then appears in Admin > วิธีชำระเงิน, and the storefront API picks it up automatically.
*/
return [
    'drivers' => [
        App\Payments\Drivers\PromptPayDriver::class,
        App\Payments\Drivers\BankTransferDriver::class,
    ],
];
