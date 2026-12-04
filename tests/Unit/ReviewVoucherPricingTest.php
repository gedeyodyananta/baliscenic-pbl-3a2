<?php

namespace Tests\Unit;

use App\Models\Voucher;
use App\Services\BookingPriceCalculator;
use Tests\TestCase;

class ReviewVoucherPricingTest extends TestCase
{
    public function test_reward_has_no_minimum_or_cap_and_is_funded_by_platform_commission(): void
    {
        $voucher = new Voucher(['discount_basis_points' => Voucher::DISCOUNT_BASIS_POINTS]);
        foreach ([100, 50000000] as $subtotal) {
            $quote = (new BookingPriceCalculator)->calculate($subtotal, 1, $voucher);
            $this->assertSame((int) ($subtotal * 0.03), $quote['discount_amount']);
            $this->assertSame((int) ($subtotal * 0.90), $quote['destination_revenue_amount']);
            $this->assertSame((int) ($subtotal * 0.07), $quote['commission_amount']);
            $this->assertSame((int) ($subtotal * 0.97), $quote['total_amount']);
        }
    }
}
