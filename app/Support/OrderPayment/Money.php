<?php

namespace App\Support\OrderPayment;

use InvalidArgumentException;

/**
 * Helper aritmatika nominal rupiah berbasis integer sen (1/100)
 * untuk menghindari galat pembulatan floating-point pada perhitungan DECIMAL(12,2).
 */
final class Money
{
    public static function toCents(int|float|string $amount): int
    {
        $normalized = is_string($amount) ? trim($amount) : number_format((float) $amount, 2, '.', '');

        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $normalized)) {
            throw new InvalidArgumentException("Nominal uang tidak valid: {$normalized}");
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative) {
            $normalized = substr($normalized, 1);
        }

        [$whole, $frac] = array_pad(explode('.', $normalized, 2), 2, '');
        $fracPadded = str_pad(substr($frac, 0, 2), 2, '0');
        $cents = ((int) $whole * 100) + (int) $fracPadded;

        return $negative ? -$cents : $cents;
    }

    public static function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $whole = intdiv($abs, 100);
        $frac = $abs % 100;

        return ($negative ? '-' : '').sprintf('%d.%02d', $whole, $frac);
    }
}
