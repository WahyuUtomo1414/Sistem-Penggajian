<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class MoneyFormatter
{
    public const MAX_RUPIAH = 999999999999;

    public static function format(int|string|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return 'Rp0';
        }

        $integerValue = self::toWholeRupiahInt($amount);

        return 'Rp'.number_format($integerValue, 0, ',', '.');
    }

    public static function normalizeWholeRupiah(mixed $value, string $field, string $label): string
    {
        if ($value === null || $value === '') {
            throw ValidationException::withMessages([
                $field => "{$label} wajib diisi.",
            ]);
        }

        $raw = is_string($value) ? trim($value) : (string) $value;
        $raw = preg_replace('/\s+/', '', $raw) ?? '';

        if (str_starts_with($raw, '-')) {
            throw ValidationException::withMessages([
                $field => "{$label} tidak boleh bernilai negatif.",
            ]);
        }

        if (preg_match('/^\d+(\.0+)?$/', $raw) === 1) {
            $wholePart = explode('.', $raw)[0];
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $raw) === 1) {
            $wholePart = str_replace('.', '', $raw);
        } else {
            throw ValidationException::withMessages([
                $field => "{$label} harus berupa bilangan Rupiah bulat nonnegatif.",
            ]);
        }

        $wholePart = ltrim($wholePart, '0');
        $wholePart = $wholePart === '' ? '0' : $wholePart;

        if (strlen($wholePart) > strlen((string) self::MAX_RUPIAH) || (int) $wholePart > self::MAX_RUPIAH) {
            throw ValidationException::withMessages([
                $field => "{$label} melebihi batas nominal yang didukung.",
            ]);
        }

        return "{$wholePart}.000000";
    }

    public static function toWholeRupiahInt(int|string $amount): int
    {
        if (is_int($amount)) {
            return $amount;
        }

        $parts = explode('.', trim($amount));

        return (int) $parts[0];
    }

    public static function fromWholeRupiahInt(int $amount): string
    {
        return "{$amount}.000000";
    }

    /**
     * @param  iterable<int|string>  $amounts
     */
    public static function sumCanonical(iterable $amounts): string
    {
        $total = 0;

        foreach ($amounts as $amount) {
            $total += self::toWholeRupiahInt($amount);
        }

        return self::fromWholeRupiahInt($total);
    }
}
