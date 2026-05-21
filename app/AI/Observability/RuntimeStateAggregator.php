<?php

namespace App\AI\Observability;

use App\AI\Realtime\RealtimeStateManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RuntimeStateAggregator
{
    protected WorkflowTraceEngine $traceEngine;
    protected RealtimeStateManager $realtimeStateManager;
    protected AgentHealthMonitor $healthMonitor;
    protected WorkflowExecutionGraph $executionGraph;

    public function __construct(
        ?WorkflowTraceEngine $traceEngine = null,
        ?RealtimeStateManager $realtimeStateManager = null,
        ?AgentHealthMonitor $healthMonitor = null,
        ?WorkflowExecutionGraph $executionGraph = null
    ) {
        $this->traceEngine = $traceEngine ?? new WorkflowTraceEngine();
        $this->realtimeStateManager = $realtimeStateManager ?? new RealtimeStateManager();
        $this->healthMonitor = $healthMonitor ?? new AgentHealthMonitor();
        $this->executionGraph = $executionGraph ?? new WorkflowExecutionGraph();

        Log::info('[RuntimeStateAggregator] Initialized');
    }

    public function getAggregateState(int $recentTraceLimit = 20): array
    {
        $recentTraces = $this->traceEngine->getRecentTraces($recentTraceLimit);
        $recentTraceIds = array_column($recentTraces, 'trace_id');
        $graphSnapshots = [];

        foreach ($recentTraceIds as $traceId) {
            $trace = $this->traceEngine->getTraceTimeline($traceId);
            if ($trace) {
                $graphSnapshots[] = $this->executionGraph->buildGraphFromTrace($trace);
            }
        }

        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'realtime_dashboard' => $this->realtimeStateManager->getDashboardSnapshot(),
            'workflow_dashboard' => $this->traceEngine->getDashboard(),
            'agent_health' => $this->healthMonitor->getDashboard(),
            'recent_traces' => $recentTraces,
            'workflow_graphs' => $graphSnapshots,
            'runtime_metrics' => $this->buildRuntimeMetrics($recentTraces),
            'explainability' => $this->extractExplainability($graphSnapshots),
        ];
    }

    protected function buildRuntimeMetrics(array $recentTraces): array
    {
        $traceCounts = array_reduce($recentTraces, function ($carry, $trace) {
            $status = $trace['status'] ?? 'other';
            $carry[$status] = ($carry[$status] ?? 0) + 1;
            return $carry;
        }, []);

        return [
            'trace_count' => count($recentTraces),
            'trace_status' => $traceCounts,
            'queue' => $this->realtimeStateManager->getState(RealtimeStateManager::STATE_QUEUE, 'global') ?? [],
            'agent_count' => count($this->realtimeStateManager->getAllStates(RealtimeStateManager::STATE_AGENT)),
            'generation_count' => count($this->realtimeStateManager->getAllStates(RealtimeStateManager::STATE_GENERATION)),
        ];
    }

    protected function extractExplainability(array $graphSnapshots): array
    {
        $chains = [];

        foreach ($graphSnapshots as $graph) {
            $decisionSteps = [];
            foreach ($graph['nodes'] as $node) {
                if (str_contains(strtolower($node['label']), 'reason')
                    || str_contains(strtolower($node['label']), 'recommend')
                    || str_contains(strtolower($node['label']), 'evolution')
                    || str_contains(strtolower($node['label']), 'memory')
                    || str_contains(strtolower($node['label']), 'agent')) {
                    $decisionSteps[] = [
                        'label' => $node['label'],
                        'duration_ms' => $node['duration_ms'] ?? 0,
                        'status' => $node['status'] ?? $node['result_status'] ?? 'unknown',
                        'summary' => $node['summary'] ?? '',
                    ];
                }
            }

            if (!empty($decisionSteps)) {
                $chains[] = [
                    'trace_id' => $graph['trace_id'] ?? null,
                    'workflow_name' => $graph['workflow_name'] ?? null,
                    'decision_chain' => $decisionSteps,
                ];
            }
        }

        return [
            'chains' => $chains,
            'top_decision_count' => count($chains),
        ];
    }

    public static function make(): self
    {
        return new self();
    }
}
