<?php

namespace App\Services;

class PaymentSettings
{
    public static function all(): array
    {
        $saved = json_decode(Store::setting('payment_channels', 'null'), true);
        $legacy = ['QRIS', 'VIRTUAL_ACCOUNT_BCA', 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'VIRTUAL_ACCOUNT_BNI', 'EMONEY_DANA'];
        $result = [];
        foreach (config('doku.channels') as $key => $label) {
            $row = ['enabled' => is_array($saved) ? (bool) ($saved[$key]['enabled'] ?? false) : in_array($key, $legacy, true)];
            foreach (['checkout', 'topup'] as $flow) {
                $row[$flow.'_type'] = $saved[$key][$flow.'_type'] ?? Store::setting($flow.'_fee_type', 'fixed');
                $row[$flow.'_value'] = $saved[$key][$flow.'_value'] ?? Store::setting($flow.'_fee_value', '0');
            }
            $result[$key] = $row;
        }
        return $result;
    }

    public static function fee(int $amount, string $flow, string $method): int
    {
        $row = self::all()[$method] ?? null;
        if (! $row || ! $row['enabled'] || ! in_array($flow, ['checkout', 'topup'], true)) return 0;
        $value = (float) $row[$flow.'_value'];
        return $row[$flow.'_type'] === 'percent'
            ? (int) round($amount * (int) round($value * 100) / 10000)
            : (int) round($value);
    }
}
