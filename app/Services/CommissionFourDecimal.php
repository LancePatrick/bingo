<?php
namespace App\Services;

use DomainException;

/** Same 4dp percent unit scale and half-up allocation as sample-platform FixedDecimal. */
final class CommissionFourDecimal
{
    public const FULL = 1_000_000;

    public static function parse(string $value): int
    {
        $value = trim($value);
        if (!preg_match('/^(?:100(?:\.0{1,4})?|(?:\d{1,2})(?:\.\d{1,4})?)$/D', $value)) {
            throw new DomainException('Enter a percentage from 0.0000 to 100.0000 with up to four decimals.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $units = ((int)$whole * 10_000) + (int)str_pad($fraction, 4, '0');
        if ($units > self::FULL) throw new DomainException('Percentage must not exceed 100.0000%.');
        return $units;
    }

    public static function format(int $units): string
    {
        if ($units < 0 || $units > self::FULL) throw new DomainException('Invalid percent units.');
        return intdiv($units, 10_000).'.'.str_pad((string)($units % 10_000), 4, '0', STR_PAD_LEFT);
    }

    /** Applies 4dp percentage to an integer-centavo pool with exact half-up rounding. */
    public static function share(int $amountCents, int $percentageUnits): int
    {
        if ($amountCents < 0 || $percentageUnits < 0 || $percentageUnits > self::FULL) {
            throw new DomainException('Invalid commission amount or percentage.');
        }
        $whole = intdiv($amountCents, self::FULL);
        $rem = $amountCents % self::FULL;
        return $whole * $percentageUnits + intdiv($rem * $percentageUnits + 500_000, self::FULL);
    }

    public static function unitsFromRate(object $rate): int
    {
        // Old purchases/rows retain 2dp basis points; new settings retain 4dp units.
        return isset($rate->rate_units) ? (int)$rate->rate_units : ((int)($rate->rate_bp ?? 0) * 100);
    }
}
