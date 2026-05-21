<?php

namespace App\AI\Evolution;

use App\AI\Cognition\TrendState;

class TrendEvolutionEngine
{
    protected TrendState $trendState;

    public function __construct(TrendState $trendState = null)
    {
        $this->trendState = $trendState ?? new TrendState([]);
    }

    public function updateTrendSignal(array $trendSignal): array
    {
        $signals = $this->trendState->getValue('signals', []);
        $signals[] = array_merge($trendSignal, ['recorded_at' => now()->toDateTimeString()]);
        $this->trendState->setValue('signals', $signals);

        $trajectory = $this->calculateTrajectory($signals);
        $this->trendState->setTrajectory($trajectory);

        return $this->trendState->toArray();
    }

    protected function calculateTrajectory(array $signals): array
    {
        if (empty($signals)) {
            return [];
        }

        $trajectory = [];
        foreach ($signals as $signal) {
            $trajectory[] = [
                'trend_name' => $signal['trend_name'] ?? 'unknown',
                'momentum' => $signal['momentum'] ?? 0.0,
                'velocity' => $signal['velocity'] ?? 0.0,
                'trend_category' => $signal['trend_category'] ?? null,
                'recorded_at' => $signal['recorded_at'] ?? now()->toDateTimeString(),
            ];
        }

        return $trajectory;
    }
}
