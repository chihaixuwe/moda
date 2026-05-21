<?php

namespace App\AI\Optimization;

use App\AI\Telemetry\InferenceProfiler;
use Illuminate\Support\Facades\Log;

class InferenceOptimizer
{
    protected InferenceProfiler $profiler;

    public function __construct(InferenceProfiler $profiler)
    {
        $this->profiler = $profiler;
    }

    public static function make(InferenceProfiler $profiler): self
    {
        return new self($profiler);
    }

    public function selectBestRoute(array $routes): array
    {
        $preferred = [];
        $average = $this->profiler->getAverageDuration();

        foreach ($routes as $route) {
            $latency = $route['expected_latency'] ?? $average;
            $score = ($route['accuracy_estimate'] ?? 0.5) - ($latency / 10);
            $preferred[$route['name']] = $score;
        }

        arsort($preferred);
        $bestRoute = key($preferred);

        Log::info('[InferenceOptimizer] Selected best route', [
            'best_route' => $bestRoute,
            'scores' => $preferred,
        ]);

        return ['route' => $bestRoute, 'score' => current($preferred)];
    }

    public function suggestModelAdjustments(array $context = []): array
    {
        $slowRoutes = $this->profiler->getSlowRoutes($context['slow_threshold'] ?? 1.2);
        $adjustments = [];

        if (!empty($slowRoutes)) {
            $adjustments[] = 'favor_cached_models';
            $adjustments[] = 'reduce_reasoning_depth';
        }

        return [
            'slow_routes' => $slowRoutes,
            'adjustments' => $adjustments,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
