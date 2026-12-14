<?php

namespace App\Services\Accounting;

use Brick\Math\BigDecimal;
use Illuminate\Validation\ValidationException;

final class Money
{
    public static function value(mixed $value): BigDecimal
    {
        try {
            $text = (string) ($value ?? '0');
            if (! preg_match('/^-?\d{1,16}(?:\.\d{1,2})?$/D', $text)) {
                throw new \InvalidArgumentException;
            }

            return BigDecimal::of($text)->toScale(2);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['amount' => 'Use a decimal amount with at most 16 whole digits and two decimal places.']);
        }
    }

    public static function signed($transaction): BigDecimal
    {
        return self::value($transaction->debit_amount)->minus(self::value($transaction->credit_amount));
    }

    public static function sum(iterable $values): BigDecimal
    {
        $total = BigDecimal::zero()->toScale(2);
        foreach ($values as $value) {
            $total = $total->plus($value);
        }

        return $total;
    }

    public static function equal($a, $b): bool
    {
        return BigDecimal::of($a)->minus($b)->abs()->isLessThanOrEqualTo('0.01');
    }
}
