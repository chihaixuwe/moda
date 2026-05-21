<?php

namespace App\AI\Simulation;

class TrendPropagationSimulator
{
    public function simulate(array $parameters = []): array
    {
        $seed = $parameters['seed'] ?? 'streetwear';
        $velocity = $parameters['velocity'] ?? rand(20, 80) / 100;
        $reach = $parameters['reach'] ?? rand(30, 90) / 100;

        return [
            'scenario' => 'trend_propagation',
            'seed' => $seed,
            'velocity' => $velocity,
            'reach' => $reach,
            'nodes_influenced' => intval($reach * 100),
            'signal_strength' => round($velocity * $reach, 2),
            'published_at' => now()->toDateTimeString(),
        ];
    }
}
