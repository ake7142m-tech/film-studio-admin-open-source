<?php

namespace App\Payments\Drivers;

use App\Payments\Contracts\PaymentDriver;

/** Thai PromptPay QR (EMVCo / Bank of Thailand format). The storefront renders `qr_payload` as a QR code. */
class PromptPayDriver implements PaymentDriver
{
    public function key(): string
    {
        return 'promptpay';
    }

    public function label(): string
    {
        return 'PromptPay (QR)';
    }

    public function fields(): array
    {
        return [
            'promptpay_id' => [
                'label' => 'เบอร์โทร (10 หลัก) หรือเลขบัตรประชาชน/ภาษี (13 หลัก)',
                'type' => 'text',
                'rules' => ['required', 'regex:/^(\d{10}|\d{13})$/'],
                'help' => 'ตัวเลขล้วน ไม่ต้องมีขีด',
            ],
            'account_name' => [
                'label' => 'ชื่อบัญชีที่แสดงให้ลูกค้า',
                'type' => 'text',
                'rules' => ['required', 'max:100'],
            ],
        ];
    }

    public function instructions(array $config, float $amount, ?string $reference = null): array
    {
        return [
            'type' => 'qr',
            'qr_payload' => self::payload((string) $config['promptpay_id'], $amount),
            'account_name' => $config['account_name'] ?? null,
            'amount' => round($amount, 2),
            'reference' => $reference,
        ];
    }

    public static function payload(string $id, float $amount): string
    {
        $id = preg_replace('/\D/', '', $id);

        if (strlen($id) === 13) {
            $target = self::tlv('02', $id);                                  // national / tax ID
        } else {
            $target = self::tlv('01', '0066' . substr($id, 1));              // mobile: 0812345678 -> 0066812345678
        }

        $merchant = self::tlv('00', 'A000000677010111') . $target;

        $body = self::tlv('00', '01')
            . self::tlv('01', '12')                                          // 12 = dynamic QR (amount fixed)
            . self::tlv('29', $merchant)
            . self::tlv('53', '764')                                         // THB
            . self::tlv('54', number_format($amount, 2, '.', ''))
            . self::tlv('58', 'TH')
            . '6304';

        return $body . self::crc16($body);
    }

    /** CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF), 4 upper-case hex chars. */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    private static function tlv(string $tag, string $value): string
    {
        return $tag . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }
}
