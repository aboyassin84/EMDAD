<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyDifferenceTest extends TestCase
{
    public function test_less_than_five_is_not_a_material_difference(): void
    {
        $this->assertFalse(Money::isMaterialDifference(0.005));
        $this->assertFalse(Money::isMaterialDifference(1));
        $this->assertFalse(Money::isMaterialDifference(4.999));
        $this->assertFalse(Money::isMaterialDifference(226154.005, 226150));
    }

    public function test_five_or_more_is_material(): void
    {
        $this->assertTrue(Money::isMaterialDifference(5));
        $this->assertTrue(Money::isMaterialDifference(527155, 527150));
    }
}
