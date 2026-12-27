<?php

namespace Database\Factories;

use App\Models\InvestmentPayment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * `offer_id` harus diberikan oleh pemanggil.
 *
 * @extends Factory<InvestmentPayment>
 */
class InvestmentPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gateway_order_id' => 'INV-'.fake()->numberBetween(1, 999).'-'.Str::upper(Str::random(10)),
            'jumlah_bayar' => fake()->numberBetween(5, 100) * 1_000_000,
            'status_bayar' => 'pending',
            'snap_token' => 'snap-'.Str::random(12),
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/'.Str::random(12),
            'dibuat_pada' => now(),
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status_bayar' => 'berhasil',
            'metode' => 'bank_transfer',
            'gateway_transaction_id' => fake()->uuid(),
            'tanggal_bayar' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(['status_bayar' => 'gagal']);
    }
}
