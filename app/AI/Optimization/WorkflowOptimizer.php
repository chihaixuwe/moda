<?php

namespace App\AI\Optimization;

use App\AI\Telemetry\WorkflowEfficiencyAnalyzer;
use Illuminate\Support\Facades\Log;

class WorkflowOptimizer
{
    protected WorkflowEfficiencyAnalyzer $analyzer;

    public function __construct(WorkflowEfficiencyAnalyzer $analyzer)
    {
        $this->analyzer = $analyzer;
    }

    public static function make(WorkflowEfficiencyAnalyzer $analyzer): self
    {
        return new self($analyzer);
    }

    public function optimizeWorkflow(string $workflowId): array
    {
        $summary = $this->analyzer->getWorkflowSummary($workflowId);
        $adjustments = [];

        if ($summary['average_duration'] > 2.0) {
            $adjustments[] = 'reduce_path_complexity';
            $adjustments[] = 'merge_similar_nodes';
        }

        if ($summary['success_rate'] < 0.7) {
            $adjustments[] = 'add_validation_checks';
            $adjustments[] = 'increase_retry_policy';
        }

        Log::info('[WorkflowOptimizer] Workflow optimization suggestions', [
            'workflow_id' => $workflowId,
            'summary' => $summary,
            'adjustments' => $adjustments,
        ]);

        return [
            'workflow_id' => $workflowId,
            'adjustments' => $adjustments,
            'summary' => $summary,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
