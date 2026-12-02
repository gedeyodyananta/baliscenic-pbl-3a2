<?php

namespace App\Services;

use App\Models\Voucher;

class BookingPriceCalculator
{
    public function calculate(float|string $unitPrice, int $quantity, ?Voucher $voucher = null): array
    {
        $subtotal = (int) round((float) $unitPrice) * $quantity;
        $destinationRevenue = (int) round($subtotal * 0.90);
        $discount = $voucher === null
            ? 0
            : (int) round($subtotal * ($voucher->discount_basis_points / 10000));
        $total = $subtotal - $discount;

        return [
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discount,
            'destination_revenue_amount' => $destinationRevenue,
            'commission_amount' => $total - $destinationRevenue,
            'total_amount' => $total,
        ];
    }
}
