<?php

namespace App\AI\Telemetry;

use Illuminate\Support\Facades\Log;

class InferenceProfiler
{
    protected array $profiles = [];

    public function profileInference(string $route, float $duration, array $details = []): void
    {
        $this->profiles[] = [
            'route' => $route,
            'duration' => $duration,
            'details' => $details,
            'timestamp' => now()->toDateTimeString(),
        ];

        Log::debug('[InferenceProfiler] Inference profiled', [
            'route' => $route,
            'duration' => $duration,
        ]);
    }

    public function getProfiles(): array
    {
        return $this->profiles;
    }

    public function getAverageDuration(): float
    {
        $count = count($this->profiles);
        if ($count === 0) {
            return 0.0;
        }

        return array_sum(array_column($this->profiles, 'duration')) / $count;
    }

    public function getSlowRoutes(float $threshold): array
    {
        return array_filter($this->profiles, fn($profile) => $profile['duration'] > $threshold);
    }
}
