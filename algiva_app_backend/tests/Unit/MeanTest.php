<?php

namespace Tests\Unit;

use App\Assessment\Calculation\Mean;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use PHPUnit\Framework\TestCase;

class MeanTest extends TestCase
{
    public function test_only_known_operations_and_explicit_precision(): void
    {
        $this->assertNull(Mean::tryFrom('arbitrary_formula'));
        $values = ['a' => BigDecimal::of(1), 'b' => BigDecimal::of(2)];
        $this->assertSame('1.67', (string) Mean::Weighted->calculate($values, ['b' => 2, 'a' => 1], 2, RoundingMode::HalfUp));
        $this->assertSame('0.000025', (string) Mean::Arithmetic->calculate([BigDecimal::of('0.0001'), BigDecimal::zero(), BigDecimal::zero(), BigDecimal::zero()]));
        $this->expectException(\InvalidArgumentException::class);
        Mean::Weighted->calculate($values, ['b' => 1]);
    }
}
