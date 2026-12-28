<?php

namespace App\Services\Umkm;

class ProductPricingCalculator
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     total_cost: float,
     *     hpp: float,
     *     break_even_price: float,
     *     sale_price: float,
     *     profit_per_unit: float,
     *     recommended_price: float,
     *     estimated_revenue: float,
     *     estimated_profit: float,
     *     markup: float,
     *     margin: float,
     *     production_quantity: int,
     *     status: string,
     *     alternatives: array<int, array{markup: int, price: float}>
     * }
     */
    public function calculate(array $input): array
    {
        $materialCost = collect($input['bahan'] ?? [])
            ->sum(fn (array $material): float => (float) ($material['quantity'] ?? 0) * (float) ($material['unit_price'] ?? $material['biaya'] ?? 0));
        $batchCost = (float) ($input['biaya_kemasan'] ?? 0)
            + (float) ($input['biaya_tenaga_kerja'] ?? 0)
            + (float) ($input['biaya_tambahan'] ?? 0);
        $productionQuantity = (int) ($input['jumlah_produksi'] ?? 0);
        $targetMarkup = max(0, (float) ($input['target_markup'] ?? 30));
        $totalCost = $materialCost + $batchCost;
        $hpp = $productionQuantity > 0 ? $totalCost / $productionQuantity : 0.0;

        $strategy = (string) ($input['strategi_harga'] ?? 'cost_based');
        $recommendedPrice = match ($strategy) {
            'manual' => $hpp,
            default => $hpp * (1 + $targetMarkup / 100),
        };
        $salePrice = ($input['metode_harga'] ?? 'manual') === 'otomatis'
            ? $recommendedPrice
            : (float) ($input['harga'] ?? 0);
        $profitPerUnit = $salePrice - $hpp;
        $margin = $salePrice > 0 ? $profitPerUnit / $salePrice * 100 : 0;
        $markup = $hpp > 0 ? $profitPerUnit / $hpp * 100 : ($salePrice > 0 ? 100 : 0);
        $status = $salePrice > $hpp ? 'menguntungkan' : ($salePrice < $hpp ? 'merugikan' : 'impas');

        return [
            'total_cost' => $totalCost,
            'hpp' => $hpp,
            'break_even_price' => $hpp,
            'sale_price' => $salePrice,
            'profit_per_unit' => $profitPerUnit,
            'recommended_price' => $recommendedPrice,
            'estimated_revenue' => $salePrice * $productionQuantity,
            'estimated_profit' => $profitPerUnit * $productionQuantity,
            'markup' => $markup,
            'margin' => $margin,
            'production_quantity' => $productionQuantity,
            'status' => $status,
            'alternatives' => collect([20, 30, 50])
                ->map(fn (int $percentage): array => ['markup' => $percentage, 'price' => $hpp * (1 + $percentage / 100)])
                ->all(),
        ];
    }
}
