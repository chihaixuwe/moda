<?php

namespace App\AI\Workflow;

use Illuminate\Support\Facades\Log;

class AdaptiveWorkflowEngine
{
    protected WorkflowEngine $workflow;
    protected array $policies;

    public function __construct(WorkflowEngine $workflow, array $policies = [])
    {
        $this->workflow = $workflow;
        $this->policies = $policies;
    }

    public static function fromWorkflow(WorkflowEngine $workflow, array $policies = []): self
    {
        return new self($workflow, $policies);
    }

    public function adapt(array $context): WorkflowEngine
    {
        foreach ($this->policies as $policy) {
            if (is_callable($policy)) {
                $policy($this->workflow, $context);
            }
        }

        if (!empty($context['trend_signal']['momentum']) && $context['trend_signal']['momentum'] > 0.75) {
            $this->prioritizeTrendPaths();
        }

        if (!empty($context['inventory_pressure']) && $context['inventory_pressure'] === 'urgent') {
            $this->shortCircuitListingPaths();
        }

        Log::info('[AdaptiveWorkflowEngine] Workflow adapted', [
            'workflow_id' => $this->workflow->getId(),
            'context' => $context,
        ]);

        return $this->workflow;
    }

    protected function prioritizeTrendPaths(): void
    {
        foreach ($this->workflow->getEdges() as $from => $edges) {
            foreach ($edges as $edge) {
                if ($edge->getToNodeId() === 'trend-analysis') {
                    $edge->setPriority($edge->getPriority() + 10);
                }
            }
        }
    }

    protected function shortCircuitListingPaths(): void
    {
        foreach ($this->workflow->getEdges() as $from => $edges) {
            foreach ($edges as $edge) {
                if ($edge->getToNodeId() === 'inventory-check') {
                    $edge->setPriority($edge->getPriority() + 5);
                }
            }
        }
    }
}
