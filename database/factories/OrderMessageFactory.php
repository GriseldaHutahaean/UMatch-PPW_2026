<?php

namespace Database\Factories;

use App\Models\OrderMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * `order_id` and `sender_id` must be supplied by the test because messages
 * belong to an existing order and one of its participants.
 *
 * @extends Factory<OrderMessage>
 */
class OrderMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message' => fake()->sentence(),
            'sent_at' => now(),
        ];
    }
}
