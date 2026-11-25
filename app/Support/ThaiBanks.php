<?php

namespace App\Support;

final class ThaiBanks
{
    private const ICON_BASE = 'https://vercel-thai-banks-icon.vercel.app/png/';

    /** @return array<string, array{thai_name: string, nice_name: string, color: string}> */
    public static function all(): array
    {
        return [
            'bbl' => ['thai_name' => 'ธนาคารกรุงเทพ', 'nice_name' => 'Bangkok Bank', 'color' => '#1e4598'],
            'kbank' => ['thai_name' => 'ธนาคารกสิกรไทย', 'nice_name' => 'Kasikornbank', 'color' => '#138f2d'],
            'rbs' => ['thai_name' => 'ธนาคาร เดอะรอยัลแบงค์อ๊อฟสกอตแลนด์', 'nice_name' => 'Royal Bank of Scotland', 'color' => '#032952'],
            'ktb' => ['thai_name' => 'ธนาคารกรุงไทย', 'nice_name' => 'Krungthai Bank', 'color' => '#1ba5e1'],
            'jpm' => ['thai_name' => 'เจพีมอร์แกนเชส', 'nice_name' => 'J.P. Morgan', 'color' => '#321c10'],
            'mufg' => ['thai_name' => 'ธนาคารแห่งโตเกียว-มิตซูบิชิ ยูเอฟเจ', 'nice_name' => 'Bank of Tokyo-Mitsubishi UFJ', 'color' => '#d61323'],
            'tmb' => ['thai_name' => 'ธนาคารทหารไทย', 'nice_name' => 'TMB Bank', 'color' => '#1279be'],
            'scb' => ['thai_name' => 'ธนาคารไทยพาณิชย์', 'nice_name' => 'Siam Commercial Bank', 'color' => '#4e2e7f'],
            'citi' => ['thai_name' => 'ธนาคารซิตี้แบงก์', 'nice_name' => 'Citibank', 'color' => '#1583c7'],
            'smbc' => ['thai_name' => 'ธนาคารซูมิโตโม มิตซุย แบงก์กิ้ง คอร์ปอเรชั่น', 'nice_name' => 'Sumitomo Mitsui Banking Corporation', 'color' => '#a0d235'],
            'sc' => ['thai_name' => 'ธนาคารสแตนดาร์ดชาร์เตอร์ด', 'nice_name' => 'Standard Chartered (Thai)', 'color' => '#0f6ea1'],
            'cimb' => ['thai_name' => 'ธนาคารซีไอเอ็มบีไทย', 'nice_name' => 'CIMB Thai Bank', 'color' => '#7e2f36'],
            'uob' => ['thai_name' => 'ธนาคารยูโอบี', 'nice_name' => 'United Overseas Bank (Thai)', 'color' => '#0b3979'],
            'bay' => ['thai_name' => 'ธนาคารกรุงศรีอยุธยา', 'nice_name' => 'Bank of Ayudhya (Krungsri)', 'color' => '#fec43b'],
            'mega' => ['thai_name' => 'ธนาคารเมกะ สากลพาณิชย์', 'nice_name' => 'Mega International Commercial Bank', 'color' => '#815e3b'],
            'boa' => ['thai_name' => 'แบงก์ออฟอเมริกา', 'nice_name' => 'Bank of America', 'color' => '#e11e3c'],
            'cacib' => ['thai_name' => 'ธนาคารเครดิต อะกริโคล', 'nice_name' => 'Crédit Agricole', 'color' => '#0e765b'],
            'gsb' => ['thai_name' => 'ธนาคารออมสิน', 'nice_name' => 'Government Savings Bank', 'color' => '#eb198d'],
            'hsbc' => ['thai_name' => 'ธนาคารเอชเอสบีซี', 'nice_name' => 'Hongkong and Shanghai Banking Corporation', 'color' => '#fd0d1b'],
            'db' => ['thai_name' => 'ธนาคารดอยช์แบงก์', 'nice_name' => 'Deutsche Bank', 'color' => '#0522a5'],
            'ghb' => ['thai_name' => 'ธนาคารอาคารสงเคราะห์', 'nice_name' => 'Government Housing Bank', 'color' => '#f57d23'],
            'baac' => ['thai_name' => 'ธนาคารเพื่อการเกษตรและสหกรณ์การเกษตร', 'nice_name' => 'Bank for Agriculture and Agricultural Cooperatives', 'color' => '#4b9b1d'],
            'mb' => ['thai_name' => 'ธนาคารมิซูโฮ', 'nice_name' => 'Mizuho Bank', 'color' => '#150b78'],
            'bnp' => ['thai_name' => 'ธนาคารบีเอ็นพี พารีบาส์', 'nice_name' => 'BNP Paribas', 'color' => '#14925e'],
            'tbank' => ['thai_name' => 'ธนาคารธนชาต', 'nice_name' => 'Thanachart Bank', 'color' => '#fc4f1f'],
            'ibank' => ['thai_name' => 'ธนาคารอิสลามแห่งประเทศไทย', 'nice_name' => 'Islamic Bank of Thailand', 'color' => '#184615'],
            'tisco' => ['thai_name' => 'ธนาคารทิสโก้', 'nice_name' => 'Tisco Bank', 'color' => '#12549f'],
            'kk' => ['thai_name' => 'ธนาคารเกียรตินาคินภัทร', 'nice_name' => 'Kiatnakin Bank', 'color' => '#199cc5'],
            'icbc' => ['thai_name' => 'ธนาคารไอซีบีซี (ไทย)', 'nice_name' => 'Industrial and Commercial Bank of China (Thai)', 'color' => '#c50f1c'],
            'tcrb' => ['thai_name' => 'ธนาคารไทยเครดิต', 'nice_name' => 'Thai Credit Retail Bank', 'color' => '#0a4ab3'],
            'lhb' => ['thai_name' => 'ธนาคารแลนด์ แอนด์ เฮ้าส์', 'nice_name' => 'Land and Houses Bank', 'color' => '#6d6e71'],
            'tmn' => ['thai_name' => 'ทรูมันนี่ วอลเล็ท', 'nice_name' => 'TrueMoney Wallet', 'color' => '#ecf0f1'],
            'pp' => ['thai_name' => 'พร้อมเพย์', 'nice_name' => 'PromptPay', 'color' => '#00427a'],
            'ttb' => ['thai_name' => 'ธนาคารทหารไทยธนชาต', 'nice_name' => 'TMBThanachart Bank', 'color' => '#ecf0f1'],
        ];
    }

    /** @return array{thai_name: string, nice_name: string, color: string}|null */
    public static function get(?string $symbol): ?array
    {
        return $symbol === null ? null : (self::all()[$symbol] ?? null);
    }

    public static function shortName(string $symbol): string
    {
        $names = [
            'bbl' => 'กรุงเทพ', 'kbank' => 'กสิกรไทย', 'rbs' => 'RBS', 'ktb' => 'กรุงไทย',
            'jpm' => 'J.P. Morgan', 'mufg' => 'MUFG', 'tmb' => 'ทีเอ็มบี', 'scb' => 'ไทยพาณิชย์',
            'citi' => 'Citi', 'smbc' => 'SMBC', 'sc' => 'สแตนดาร์ดชาร์เตอร์ด', 'cimb' => 'CIMB ไทย',
            'uob' => 'UOB', 'bay' => 'กรุงศรี', 'mega' => 'Mega', 'boa' => 'Bank of America',
            'cacib' => 'Crédit Agricole', 'gsb' => 'ออมสิน', 'hsbc' => 'HSBC', 'db' => 'Deutsche Bank',
            'ghb' => 'ธอส.', 'baac' => 'ธ.ก.ส.', 'mb' => 'Mizuho', 'bnp' => 'BNP Paribas',
            'tbank' => 'ธนชาต', 'ibank' => 'อิสลามไทย', 'tisco' => 'ทิสโก้', 'kk' => 'เกียรตินาคินภัทร',
            'icbc' => 'ICBC ไทย', 'tcrb' => 'ไทยเครดิต', 'lhb' => 'แลนด์ แอนด์ เฮ้าส์',
            'tmn' => 'TrueMoney', 'pp' => 'PromptPay', 'ttb' => 'ttb',
        ];

        return $names[$symbol] ?? (self::get($symbol)['thai_name'] ?? $symbol);
    }

    public static function iconUrl(string $symbol): string
    {
        return self::ICON_BASE . rawurlencode($symbol);
    }
}
