<?php

namespace App\AI\Telemetry;

use Carbon\Carbon;

class RuntimeTrace
{
    protected string $workflowId;
    protected float $startTime;
    protected ?float $endTime = null;
    protected array $steps = [];

    public function __construct(string $workflowId)
    {
        $this->workflowId = $workflowId;
        $this->startTime = microtime(true);
    }

    public function recordStep(AgentExecutionTrace $step): void
    {
        $this->steps[] = $step->toArray();
    }

    public function complete(): void
    {
        $this->endTime = microtime(true);
    }

    public function getDurationMs(): float
    {
        return isset($this->endTime) ? ($this->endTime - $this->startTime) * 1000 : (microtime(true) - $this->startTime) * 1000;
    }

    public function toArray(): array
    {
        $endTime = $this->endTime ?? microtime(true);
        $startedAt = Carbon::createFromTimestampMs((int)round($this->startTime * 1000));
        $completedAt = Carbon::createFromTimestampMs((int)round($endTime * 1000));

        return [
            'workflow_id' => $this->workflowId,
            'duration_ms' => round($this->getDurationMs(), 2),
            'steps' => $this->steps,
            'started_at' => $startedAt->toDateTimeString(),
            'completed_at' => $completedAt->toDateTimeString(),
            'step_count' => count($this->steps),
        ];
    }
}
