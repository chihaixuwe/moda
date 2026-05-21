<?php

namespace App\AI\Observability;

use App\AI\Replay\ReplayEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TraceReplayEngine
{
    protected ReplayEngine $replayEngine;
    protected WorkflowTraceEngine $traceEngine;
    protected WorkflowExecutionGraph $executionGraph;

    public function __construct(
        ?ReplayEngine $replayEngine = null,
        ?WorkflowTraceEngine $traceEngine = null,
        ?WorkflowExecutionGraph $executionGraph = null
    ) {
        $this->replayEngine = $replayEngine ?? ReplayEngine::make();
        $this->traceEngine = $traceEngine ?? new WorkflowTraceEngine();
        $this->executionGraph = $executionGraph ?? new WorkflowExecutionGraph();

        Log::info('[TraceReplayEngine] Initialized');
    }

    public function runReplay(?string $startDate = null, ?string $endDate = null, bool $dryRun = true, ?int $tenantId = null): array
    {
        $start = $startDate ? Carbon::parse($startDate) : null;
        $end = $endDate ? Carbon::parse($endDate) : null;

        if ($tenantId) {
            $this->replayEngine->getLoader()->setTenantId($tenantId);
        }

        return $this->replayEngine->run($start, $end, $dryRun);
    }

    public function replayTrace(string $traceId, bool $dryRun = true): array
    {
        $trace = $this->traceEngine->getTraceTimeline($traceId);

        if (!$trace) {
            throw new \InvalidArgumentException("Trace [{$traceId}] not found");
        }

        $graph = $this->executionGraph->buildGraphFromTrace($trace);
        $simulation = $this->simulateTrace($trace, $dryRun);

        return [
            'trace' => $trace,
            'graph' => $graph,
            'simulation' => $simulation,
        ];
    }

    protected function simulateTrace(array $trace, bool $dryRun): array
    {
        $timeline = $trace['timeline'] ?? [];
        $steps = [];
        $warnings = [];
        $successCount = 0;
        $failureCount = 0;

        foreach ($timeline as $index => $node) {
            $success = $node['success'] ?? true;
            $result = $node['result'] ?? null;

            if ($success) {
                $successCount++;
            } else {
                $failureCount++;
                $warnings[] = [
                    'node_id' => $node['node_id'] ?? 'node_' . $index,
                    'node_name' => $node['node_name'] ?? 'unknown',
                    'error' => $node['error'] ?? 'unknown',
                ];
            }

            $steps[] = [
                'step' => $node['node_name'] ?? 'step_' . $index,
                'success' => $success,
                'duration_ms' => $node['duration_ms'] ?? 0,
                'dry_run' => $dryRun,
                'result' => $result,
                'timestamp' => $node['timestamp'] ?? now()->toDateTimeString(),
            ];
        }

        return [
            'trace_id' => $trace['trace_id'] ?? null,
            'workflow_id' => $trace['workflow_id'] ?? null,
            'workflow_name' => $trace['workflow_name'] ?? null,
            'dry_run' => $dryRun,
            'started_at' => Carbon::now()->toDateTimeString(),
            'steps' => $steps,
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'warnings' => $warnings,
            'result_summary' => $this->buildResultSummary($trace, $successCount, $failureCount, $dryRun),
        ];
    }

    protected function buildResultSummary(array $trace, int $successCount, int $failureCount, bool $dryRun): array
    {
        $duration = $trace['duration_seconds'] ?? 0;
        $successRate = $successCount + $failureCount > 0 ? ($successCount / ($successCount + $failureCount)) : 1.0;

        return [
            'trace_id' => $trace['trace_id'] ?? null,
            'workflow_name' => $trace['workflow_name'] ?? null,
            'status' => $trace['status'] ?? 'unknown',
            'started_at' => $trace['started_at'] ?? null,
            'completed_at' => $trace['completed_at'] ?? null,
            'duration_seconds' => $duration,
            'success_rate' => round($successRate, 2),
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'dry_run' => $dryRun,
        ];
    }

    public static function make(): self
    {
        return new self();
    }
}
