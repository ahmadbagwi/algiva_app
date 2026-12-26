<?php

declare(strict_types=1);

namespace App\Assessment\Calculation;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

// Only typed operations are accepted. Grouping and eligibility belong to the caller.
enum Mean: string
{
    case Arithmetic = 'arithmetic_mean';
    case Weighted = 'weighted_mean';

    /** @param array<string,BigDecimal> $values @param array<string,int|string> $weights */
    public function calculate(array $values, array $weights = [], ?int $precision = null, RoundingMode $rounding = RoundingMode::Unnecessary): BigDecimal
    {
        if (! $values || ($this === self::Arithmetic && $weights) || ($this === self::Weighted && (array_diff_key($values, $weights) || array_diff_key($weights, $values)))) {
            throw new InvalidArgumentException('Nilai dan bobot tidak sesuai metode.');
        }
        $sum = BigDecimal::zero();
        $total = BigDecimal::zero();
        foreach ($values as $key => $value) {
            if (! $value instanceof BigDecimal) {
                throw new InvalidArgumentException('Nilai desimal diperlukan.');
            }
            $weight = BigDecimal::of($this === self::Weighted ? $weights[$key] : 1);
            if ($weight->isNegative()) {
                throw new InvalidArgumentException('Bobot negatif.');
            }
            $sum = $sum->plus($value->multipliedBy($weight));
            $total = $total->plus($weight);
        }
        if ($total->isZero()) {
            throw new InvalidArgumentException('Total bobot harus positif.');
        }

        return $precision === null ? $sum->dividedByExact($total) : $sum->dividedBy($total, $precision, $rounding);
    }
}
