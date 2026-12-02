<?php

namespace Database\Factories;

use App\Models\Investment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tawaran (`offer_id`) harus diberikan oleh pemanggil.
 *
 * @extends Factory<Investment>
 */
class InvestmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nominal' => fake()->numberBetween(5, 100) * 1_000_000,
            'tanggal_investasi' => fake()->dateTimeBetween('-1 month'),
            'status_investasi' => 'aktif',
            'return_diterima' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status_investasi' => 'selesai']);
    }
}
