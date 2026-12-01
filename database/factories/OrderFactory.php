<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->numberBetween(50000, 1000000);
        $shipping = 15000;
        $discount = 0;
        $final = $total + $shipping - $discount;
        $commPercent = 5.0;
        $commAmount = round($total * ($commPercent / 100), 2);
        $sellerNet = round($total - $commAmount, 2);

        return [
            'invoice_number' => 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'user_id' => User::factory()->buyer(),
            'store_id' => Store::factory(),
            'voucher_id' => null,
            'total_amount' => $total,
            'shipping_cost' => $shipping,
            'discount_amount' => $discount,
            'final_amount' => $final,
            'commission_percent' => $commPercent,
            'commission_amount' => $commAmount,
            'seller_net' => $sellerNet,
            'status' => fake()->randomElement(['pending', 'processing', 'shipped', 'completed', 'cancelled']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
