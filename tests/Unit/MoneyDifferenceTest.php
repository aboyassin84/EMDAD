<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyDifferenceTest extends TestCase
{
    public function test_five_millimes_is_not_a_material_difference(): void
    {
        $this->assertFalse(Money::isMaterialDifference(226150.005, 226150));
        $this->assertFalse(Money::isMaterialDifference(0.005));
        $this->assertFalse(Money::isMaterialDifference(1));
    }

    public function test_more_than_one_dinar_is_material(): void
    {
        $this->assertTrue(Money::isMaterialDifference(1.001));
        $this->assertTrue(Money::isMaterialDifference(527152, 527150));
    }
}
