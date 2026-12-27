<?php

namespace Database\Factories;

use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Penerima notifikasi (`user_id`) harus diberikan oleh pemanggil.
 *
 * @extends Factory<UserNotification>
 */
class UserNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => fake()->randomElement(['info', 'investasi']),
            'judul' => fake()->sentence(4),
            'isi' => fake()->sentence(12),
            'status_baca' => false,
            'waktu' => fake()->dateTimeBetween('-1 week'),
        ];
    }

    public function read(): static
    {
        return $this->state(['status_baca' => true]);
    }
}
