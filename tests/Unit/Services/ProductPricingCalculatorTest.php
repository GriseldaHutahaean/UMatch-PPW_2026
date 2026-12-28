<?php

use App\Services\Umkm\ProductPricingCalculator;

it('calculates sambal andaliman simple pricing results', function (): void {
    $result = app(ProductPricingCalculator::class)->calculate([
        'bahan' => [
            ['quantity' => 1, 'unit_price' => 170000],
        ],
        'biaya_kemasan' => 40000,
        'biaya_tenaga_kerja' => 50000,
        'biaya_tambahan' => 20000,
        'jumlah_produksi' => 20,
        'metode_harga' => 'otomatis',
        'strategi_harga' => 'cost_based',
        'target_markup' => 30,
    ]);

    expect($result['total_cost'])->toBe(280000.0)
        ->and($result['hpp'])->toBe(14000.0)
        ->and($result['recommended_price'])->toBe(18200.0)
        ->and($result['sale_price'])->toBe(18200.0)
        ->and($result['profit_per_unit'])->toBe(4200.0)
        ->and($result['margin'])->toBe(23.076923076923077)
        ->and($result['estimated_revenue'])->toBe(364000.0)
        ->and($result['estimated_profit'])->toBe(84000.0);
});

it('does not divide by zero when production quantity is empty', function (): void {
    $result = app(ProductPricingCalculator::class)->calculate([
        'bahan' => [],
        'jumlah_produksi' => 0,
        'metode_harga' => 'otomatis',
        'strategi_harga' => 'cost_based',
        'target_markup' => 30,
    ]);

    expect($result['hpp'])->toBe(0.0)
        ->and($result['sale_price'])->toBe(0.0)
        ->and($result['estimated_revenue'])->toBe(0.0)
        ->and($result['estimated_profit'])->toBe(0.0);
});
