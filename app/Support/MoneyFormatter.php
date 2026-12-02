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

        $raw = is_string($value) ? trim($value) : (is_int($value) ? (string) $value : '');

        if (str_starts_with($raw, '-')) {
            throw ValidationException::withMessages([
                $field => "{$label} tidak boleh bernilai negatif.",
            ]);
        }

        if (preg_match('/^\d+$/D', $raw) !== 1) {
            throw ValidationException::withMessages([
                $field => "{$label} harus berupa angka Rupiah bulat tanpa titik, koma, atau pemisah ribuan. Contoh: 1500000.",
            ]);
        }

        $wholePart = ltrim($raw, '0');
        $wholePart = $wholePart === '' ? '0' : $wholePart;

        if (strlen($wholePart) > strlen((string) self::MAX_RUPIAH) || (int) $wholePart > self::MAX_RUPIAH) {
            throw ValidationException::withMessages([
                $field => "{$label} melebihi batas nominal yang didukung.",
            ]);
        }

        return "{$wholePart}.000000";
    }

    /** Database decimal strings are internal values, never ambiguous user input. */
    public static function normalizeCanonicalRupiah(int|string $value, string $field, string $label): string
    {
        $raw = (string) $value;

        if (preg_match('/^(\d+)\.0{6}$/D', $raw, $matches) === 1) {
            $raw = $matches[1];
        }

        return self::normalizeWholeRupiah($raw, $field, $label);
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
