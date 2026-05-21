<?php

namespace App\AI\Meta;

use Illuminate\Support\Facades\Log;

class CognitiveHealthMonitor
{
    protected array $healthSignals = [];

    public function recordSignal(string $signal, array $details = []): void
    {
        $this->healthSignals[] = [
            'signal' => $signal,
            'details' => $details,
            'recorded_at' => now()->toDateTimeString(),
        ];

        Log::debug('[CognitiveHealthMonitor] Signal recorded', [
            'signal' => $signal,
        ]);
    }

    public function assessHealth(): array
    {
        $failureSignals = array_filter($this->healthSignals, fn($entry) => $entry['signal'] === 'failure');
        $latencySignals = array_filter($this->healthSignals, fn($entry) => $entry['signal'] === 'latency_warning');

        return [
            'signal_count' => count($this->healthSignals),
            'failures' => count($failureSignals),
            'latency_issues' => count($latencySignals),
            'health_score' => max(0, 1 - (count($failureSignals) * 0.1) - (count($latencySignals) * 0.05)),
            'recorded_at' => now()->toDateTimeString(),
        ];
    }
}
