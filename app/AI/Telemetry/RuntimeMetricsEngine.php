<?php

namespace App\AI\Telemetry;

use Illuminate\Support\Facades\Log;

class RuntimeMetricsEngine
{
    protected array $metrics = [];
    protected array $history = [];

    public function recordMetric(string $key, $value, array $metadata = []): void
    {
        $this->metrics[$key] = $value;
        $this->history[] = [
            'key' => $key,
            'value' => $value,
            'metadata' => $metadata,
            'recorded_at' => now()->toDateTimeString(),
        ];

        Log::debug('[RuntimeMetricsEngine] Metric recorded', [
            'key' => $key,
            'value' => $value,
        ]);
    }

    public function getMetric(string $key, $default = null)
    {
        return $this->metrics[$key] ?? $default;
    }

    public function getMetrics(): array
    {
        return $this->metrics;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function summarize(): array
    {
        return [
            'metric_count' => count($this->metrics),
            'history_entries' => count($this->history),
            'metrics' => $this->metrics,
        ];
    }

    public function snapshot(): array
    {
        return [
            'metrics' => $this->metrics,
            'history' => $this->history,
            'captured_at' => now()->toDateTimeString(),
        ];
    }
}
