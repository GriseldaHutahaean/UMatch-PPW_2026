<?php

namespace Database\Factories;

use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Percakapan dan pengirim (`conversation_id`, `sender_user_id`) harus diberikan
 * oleh pemanggil.
 *
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isi' => fake()->sentence(),
            'waktu' => fake()->dateTimeBetween('-1 day'),
            'dibaca_pada' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn () => ['dibaca_pada' => now()]);
    }
}
