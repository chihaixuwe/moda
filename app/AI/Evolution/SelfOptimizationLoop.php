<?php

namespace App\AI\Evolution;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SelfOptimizationLoop
{
    protected ?string $currentCycleId = null;
    protected array $cycleData = [];
    protected int $cycleCount = 0;
    protected array $cycleHistory = [];

    public function startCycle(string $cycleId): void
    {
        $this->currentCycleId = $cycleId;
        $this->cycleData = [
            'cycle_id' => $cycleId,
            'started_at' => now()->toDateTimeString(),
            'steps' => [],
        ];

        Log::info('[SelfOptimizationLoop] Starting evolution cycle', ['cycle_id' => $cycleId]);
    }

    public function collectMetrics(array $metrics): void
    {
        $this->recordStep('collect_metrics', $metrics);
        Log::info('[SelfOptimizationLoop] Metrics collected', ['cycle_id' => $this->currentCycleId]);
    }

    public function analyze(array $analysis): void
    {
        $this->recordStep('analyze', $analysis);
        Log::info('[SelfOptimizationLoop] Analysis completed', ['cycle_id' => $this->currentCycleId]);
    }

    public function evaluateFitness(array $fitnessScores): void
    {
        $this->recordStep('evaluate_fitness', $fitnessScores);
        Log::info('[SelfOptimizationLoop] Fitness evaluated', ['cycle_id' => $this->currentCycleId]);
    }

    public function mutate(array $mutations): void
    {
        $this->recordStep('mutate', $mutations);
        Log::info('[SelfOptimizationLoop] Mutations generated', ['cycle_id' => $this->currentCycleId]);
    }

    public function deploy(array $deployments): void
    {
        $this->recordStep('deploy', $deployments);
        Log::info('[SelfOptimizationLoop] Deployments completed', ['cycle_id' => $this->currentCycleId]);
    }

    public function monitor(): void
    {
        $this->recordStep('monitor', ['status' => 'monitoring']);
        Log::info('[SelfOptimizationLoop] Monitoring started', ['cycle_id' => $this->currentCycleId]);
    }

    public function endCycle(): void
    {
        $this->cycleData['ended_at'] = now()->toDateTimeString();
        $this->cycleData['duration_seconds'] = $this->calculateDuration();

        $this->cycleHistory[] = $this->cycleData;
        $this->cycleCount++;

        if (count($this->cycleHistory) > 100) {
            array_shift($this->cycleHistory);
        }

        Cache::put('evolution:last_cycle', $this->cycleData, 86400);
        Cache::put('evolution:cycle_count', $this->cycleCount, 86400);

        Log::info('[SelfOptimizationLoop] Evolution cycle completed', [
            'cycle_id' => $this->currentCycleId,
            'duration' => $this->cycleData['duration_seconds'],
        ]);

        $this->currentCycleId = null;
    }

    protected function recordStep(string $stepName, array $data): void
    {
        $this->cycleData['steps'][] = [
            'step' => $stepName,
            'data' => $data,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    protected function calculateDuration(): float
    {
        $startedAt = strtotime($this->cycleData['started_at']);
        $endedAt = strtotime($this->cycleData['ended_at']);
        return round($endedAt - $startedAt, 2);
    }

    public function getStatus(): array
    {
        return [
            'is_running' => $this->currentCycleId !== null,
            'current_cycle_id' => $this->currentCycleId,
            'cycle_count' => $this->cycleCount,
            'history_count' => count($this->cycleHistory),
        ];
    }

    public function getCurrentCycle(): ?array
    {
        return $this->currentCycleId ? $this->cycleData : null;
    }

    public function getLastCycle(): ?array
    {
        return Cache::get('evolution:last_cycle');
    }

    public function getCycleHistory(int $limit = 10): array
    {
        return array_slice($this->cycleHistory, -$limit);
    }

    public function getAverageCycleTime(): ?float
    {
        if (empty($this->cycleHistory)) {
            return null;
        }

        $totalDuration = array_sum(array_column($this->cycleHistory, 'duration_seconds'));
        return round($totalDuration / count($this->cycleHistory), 2);
    }

    public function reset(): void
    {
        $this->currentCycleId = null;
        $this->cycleData = [];
        Log::info('[SelfOptimizationLoop] Loop reset');
    }
}
