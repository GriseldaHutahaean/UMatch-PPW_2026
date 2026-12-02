<?php

namespace App\Services;

class ProductPricingCalculator
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{total_cost: float, hpp: float, profit_per_unit: float, recommended_price: float, estimated_profit: float, margin: float, production_quantity: int}
     */
    public function calculate(array $input): array
    {
        $materials = collect($input['bahan'] ?? [])
            ->sum(fn (array $material): float => (float) ($material['biaya'] ?? 0));
        $packaging = (float) ($input['biaya_kemasan'] ?? 0);
        $labor = (float) ($input['biaya_tenaga_kerja'] ?? 0);
        $additional = (float) ($input['biaya_tambahan'] ?? 0);
        $productionQuantity = max(1, (int) ($input['jumlah_produksi'] ?? 1));
        $margin = max(0, (float) ($input['target_margin'] ?? 0));
        $totalCost = $materials + $packaging + $labor + $additional;
        $hpp = $totalCost / $productionQuantity;
        $profitPerUnit = $hpp * ($margin / 100);

        return [
            'total_cost' => $totalCost,
            'hpp' => $hpp,
            'profit_per_unit' => $profitPerUnit,
            'recommended_price' => $hpp + $profitPerUnit,
            'estimated_profit' => $profitPerUnit * $productionQuantity,
            'margin' => $margin,
            'production_quantity' => $productionQuantity,
        ];
    }
}
