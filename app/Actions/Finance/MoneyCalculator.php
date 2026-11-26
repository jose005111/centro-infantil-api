<?php

namespace App\Actions\Finance;

final class MoneyCalculator
{
    public static function add(string $left, string $right): string
    {
        return bcadd($left, $right, 2);
    }

    public static function subtract(string $left, string $right): string
    {
        return bcsub($left, $right, 2);
    }

    public static function multiply(string $left, string $right, int $scale = 2): string
    {
        return bcmul($left, $right, $scale);
    }

    public static function compare(string $left, string $right, int $scale = 2): int
    {
        return bccomp($left, $right, $scale);
    }

    public static function isGreaterThan(string $left, string $right, int $scale = 2): bool
    {
        return self::compare($left, $right, $scale) > 0;
    }

    public static function isPositive(string $value): bool
    {
        return self::compare($value, '0.00') > 0;
    }

    public static function roundHalfUp(string $value, int $scale = 2): string
    {
        $increment = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';
        $adjustment = self::compare($value, '0.00') < 0 ? '-'.$increment : $increment;

        return bcadd($value, $adjustment, $scale);
    }

    public static function format(string $value): string
    {
        return bcadd($value, '0', 2);
    }
}
