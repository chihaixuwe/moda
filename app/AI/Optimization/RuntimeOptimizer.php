<?php

namespace App\AI\Optimization;

use App\AI\Telemetry\RuntimeMetricsEngine;
use Illuminate\Support\Facades\Log;

class RuntimeOptimizer
{
    protected RuntimeMetricsEngine $metricsEngine;

    public function __construct(RuntimeMetricsEngine $metricsEngine)
    {
        $this->metricsEngine = $metricsEngine;
    }

    public static function make(RuntimeMetricsEngine $metricsEngine): self
    {
        return new self($metricsEngine);
    }

    public function optimize(): array
    {
        $cpuUsage = $this->metricsEngine->getMetric('cpu_usage', 0);
        $memoryUsage = $this->metricsEngine->getMetric('memory_usage', 0);
        $taskLatency = $this->metricsEngine->getMetric('average_task_latency', 0);

        $actions = [];

        if ($cpuUsage > 0.75) {
            $actions[] = 'reduce_concurrent_inference';
        }

        if ($memoryUsage > 0.8) {
            $actions[] = 'trim_cached_models';
        }

        if ($taskLatency > 1.2) {
            $actions[] = 'route_to_faster_agent';
        }

        Log::info('[RuntimeOptimizer] Optimization recommendations', [
            'actions' => $actions,
            'metrics' => compact('cpuUsage', 'memoryUsage', 'taskLatency'),
        ]);

        return [
            'actions' => $actions,
            'metrics' => compact('cpuUsage', 'memoryUsage', 'taskLatency'),
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
