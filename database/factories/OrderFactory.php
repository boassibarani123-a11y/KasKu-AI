<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_code' => Order::generateCode(),
            'amount' => config('billing.price'),
            'currency' => config('billing.currency'),
            'expires_at' => now()->addHour(),
        ];
    }
}
