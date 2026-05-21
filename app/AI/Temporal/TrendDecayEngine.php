<?php

namespace App\AI\Temporal;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TrendDecayEngine
{
    protected array $decayModels;

    protected array $trendStates;

    public function __construct()
    {
        $this->decayModels = $this->initializeDecayModels();
        $this->trendStates = [];
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeDecayModels(): array
    {
        return [
            'exponential' => [
                'name' => 'Exponential Decay',
                'formula' => 'V(t) = V0 * e^(-λt)',
                'half_life_days' => 21,
                'lambda' => 0.033,
            ],
            'linear' => [
                'name' => 'Linear Decay',
                'formula' => 'V(t) = V0 - kt',
                'decay_per_day' => 0.02,
            ],
            'seasonal' => [
                'name' => 'Seasonal Decay',
                'formula' => 'V(t) = V0 * (seasonal_factor + decay)',
                'cycle_days' => 90,
                'seasonal_amplitude' => 0.3,
            ],
            'step' => [
                'name' => 'Step Decay',
                'formula' => 'V(t) = V0 * step_function(t)',
                'steps' => [
                    ['days' => 7, 'multiplier' => 0.9],
                    ['days' => 30, 'multiplier' => 0.7],
                    ['days' => 60, 'multiplier' => 0.5],
                    ['days' => 90, 'multiplier' => 0.3],
                ],
            ],
        ];
    }

    public function registerTrend(string $trendId, string $trendName, float $initialMomentum = 1.0, string $decayModel = 'exponential'): array
    {
        $registrationId = uniqid('trend_decay_', true);

        Log::info('[TrendDecayEngine] Registering trend for decay', [
            'registration_id' => $registrationId,
            'trend_id' => $trendId,
            'trend_name' => $trendName,
            'decay_model' => $decayModel,
        ]);

        $trendState = [
            'registration_id' => $registrationId,
            'trend_id' => $trendId,
            'trend_name' => $trendName,
            'initial_momentum' => $initialMomentum,
            'current_momentum' => $initialMomentum,
            'decay_model' => $decayModel,
            'registered_at' => Carbon::now()->toDateTimeString(),
            'registered_unix' => Carbon::now()->timestamp,
            'last_updated' => Carbon::now()->toDateTimeString(),
            'peak_momentum' => $initialMomentum,
            'peak_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->trendStates[$trendId] = $trendState;

        return $trendState;
    }

    public function updateMomentum(string $trendId, float $delta): array
    {
        if (!isset($this->trendStates[$trendId])) {
            return [
                'success' => false,
                'error' => 'Trend not registered',
            ];
        }

        $state = &$this->trendStates[$trendId];
        $oldMomentum = $state['current_momentum'];
        $state['current_momentum'] = max(0, min(1.5, $oldMomentum + $delta));

        if ($state['current_momentum'] > $state['peak_momentum']) {
            $state['peak_momentum'] = $state['current_momentum'];
            $state['peak_at'] = Carbon::now()->toDateTimeString();
        }

        $state['last_updated'] = Carbon::now()->toDateTimeString();

        return [
            'success' => true,
            'trend_id' => $trendId,
            'old_momentum' => $oldMomentum,
            'new_momentum' => $state['current_momentum'],
            'delta' => $delta,
        ];
    }

    public function calculateDecay(string $trendId, ?Carbon $atTime = null): array
    {
        if (!isset($this->trendStates[$trendId])) {
            return [
                'success' => false,
                'error' => 'Trend not registered',
            ];
        }

        $state = $this->trendStates[$trendId];
        $model = $this->decayModels[$state['decay_model']] ?? $this->decayModels['exponential'];
        $atTime = $atTime ?? Carbon::now();
        $registeredAt = Carbon::parse($state['registered_at']);
        $daysSinceRegistered = $registeredAt->diffInDays($atTime);

        $decayedValue = $this->applyDecayModel($state['initial_momentum'], $daysSinceRegistered, $model);
        $timeDecayFactor = $decayedValue / max(0.01, $state['initial_momentum']);
        $currentValue = $state['current_momentum'] * $timeDecayFactor;

        return [
            'success' => true,
            'trend_id' => $trendId,
            'trend_name' => $state['trend_name'],
            'days_since_registered' => $daysSinceRegistered,
            'decay_model' => $state['decay_model'],
            'initial_momentum' => $state['initial_momentum'],
            'current_momentum' => $state['current_momentum'],
            'time_decay_factor' => $timeDecayFactor,
            'decayed_value' => $decayedValue,
            'adjusted_value' => $currentValue,
            'half_life_days' => $model['half_life_days'] ?? null,
        ];
    }

    public function predictFuture(string $trendId, int $daysAhead = 30): array
    {
        if (!isset($this->trendStates[$trendId])) {
            return [
                'success' => false,
                'error' => 'Trend not registered',
            ];
        }

        $state = $this->trendStates[$trendId];
        $model = $this->decayModels[$state['decay_model']] ?? $this->decayModels['exponential'];

        $predictions = [];
        $currentValue = $state['current_momentum'];

        for ($i = 1; $i <= $daysAhead; $i++) {
            $date = Carbon::now()->addDays($i);
            $daysSinceRegistered = Carbon::parse($state['registered_at'])->diffInDays($date);
            $decayedValue = $this->applyDecayModel($state['initial_momentum'], $daysSinceRegistered, $model);
            $timeDecayFactor = $decayedValue / max(0.01, $state['initial_momentum']);
            $predictedValue = $currentValue * $timeDecayFactor;

            $predictions[] = [
                'date' => $date->toDateString(),
                'days_ahead' => $i,
                'predicted_value' => $predictedValue,
                'decay_factor' => $timeDecayFactor,
            ];

            $currentValue = $predictedValue;
        }

        $firstPrediction = $predictions[0]['predicted_value'];
        $lastPrediction = end($predictions)['predicted_value'];
        $totalChange = $lastPrediction - $state['current_momentum'];
        $percentChange = ($totalChange / max(0.01, $state['current_momentum'])) * 100;

        return [
            'success' => true,
            'trend_id' => $trendId,
            'trend_name' => $state['trend_name'],
            'days_ahead' => $daysAhead,
            'current_value' => $state['current_momentum'],
            'predicted_end_value' => $lastPrediction,
            'total_change' => $totalChange,
            'percent_change' => round($percentChange, 2),
            'trajectory' => $totalChange > 0.05 ? 'rising' : ($totalChange < -0.05 ? 'falling' : 'stable'),
            'predictions' => $predictions,
        ];
    }

    public function identifyDecayingTrends(float $threshold = 0.3): array
    {
        $decaying = [];

        foreach ($this->trendStates as $trendId => $state) {
            $decay = $this->calculateDecay($trendId);

            if ($decay['success'] && $decay['adjusted_value'] < $threshold) {
                $decaying[] = [
                    'trend_id' => $trendId,
                    'trend_name' => $state['trend_name'],
                    'current_momentum' => $state['current_momentum'],
                    'adjusted_value' => $decay['adjusted_value'],
                    'days_since_peak' => Carbon::parse($state['peak_at'])->diffInDays(),
                    'urgency' => $decay['adjusted_value'] < 0.15 ? 'high' : ($decay['adjusted_value'] < 0.3 ? 'medium' : 'low'),
                ];
            }
        }

        usort($decaying, fn($a, $b) => $a['adjusted_value'] <=> $b['adjusted_value']);

        return [
            'decaying_count' => count($decaying),
            'threshold' => $threshold,
            'decaying_trends' => $decaying,
        ];
    }

    protected function applyDecayModel(float $initialValue, float $days, array $model): float
    {
        switch ($model['name'] ?? 'Exponential Decay') {
            case 'Exponential Decay':
                $lambda = $model['lambda'] ?? 0.033;
                return $initialValue * exp(-$lambda * $days);

            case 'Linear Decay':
                $decayPerDay = $model['decay_per_day'] ?? 0.02;
                return max(0, $initialValue - ($decayPerDay * $days));

            case 'Step Decay':
                $multiplier = 1.0;
                $steps = $model['steps'] ?? [];

                foreach ($steps as $step) {
                    if ($days >= $step['days']) {
                        $multiplier = $step['multiplier'];
                    }
                }

                return $initialValue * $multiplier;

            default:
                $lambda = 0.033;
                return $initialValue * exp(-$lambda * $days);
        }
    }

    public function getDecayModels(): array
    {
        return $this->decayModels;
    }

    public function getTrendStates(): array
    {
        return $this->trendStates;
    }

    public function toArray(): array
    {
        return [
            'decay_models_count' => count($this->decayModels),
            'registered_trends_count' => count($this->trendStates),
            'decay_models' => $this->decayModels,
        ];
    }
}
