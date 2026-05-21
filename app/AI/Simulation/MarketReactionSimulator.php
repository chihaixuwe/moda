<?php

namespace App\AI\Simulation;

class MarketReactionSimulator
{
    public function simulate(array $parameters = []): array
    {
        $productType = $parameters['product_type'] ?? 'apparel';
        $launchEffect = $parameters['launch_effect'] ?? rand(30, 90) / 100;
        $priceSensitivity = $parameters['price_sensitivity'] ?? rand(20, 80) / 100;

        return [
            'scenario' => 'market_reaction',
            'product_type' => $productType,
            'launch_effect' => $launchEffect,
            'price_sensitivity' => $priceSensitivity,
            'conversion_estimate' => round($launchEffect * (1 - $priceSensitivity) * 1.1, 2),
            'inventory_pressure' => $launchEffect > 0.7 ? 'high' : 'moderate',
            'computed_at' => now()->toDateTimeString(),
        ];
    }
}
