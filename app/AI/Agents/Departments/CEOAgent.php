<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;
use App\AI\Agents\Core\AgentResponse;
use App\AI\Agents\Core\AgentMessage;

class CEOAgent extends BaseAgent
{
    protected string $name = 'ceo-agent';
    protected string $description = '负责最终协调、Agent 冲突处理、审批决策的 Agent';
    protected array $capabilities = [
        'coordinate_agents',
        'resolve_conflicts',
        'approve_high_value',
        'make_strategic_decision',
        'generate_ceo_summary',
    ];

    protected array $pendingDecisions = [];
    protected array $agentConversations = [];

    public function __construct(
        ?int $tenantId = null,
        ?\App\AI\Core\DataEngine\DataEngine $dataEngine = null,
        ?\App\AI\Memory\MemoryEngine $memoryEngine = null,
        ?\App\AI\Agents\Core\AgentRegistry $agentRegistry = null
    ) {
        parent::__construct($tenantId, $dataEngine, $memoryEngine, $agentRegistry);

        $this->subscribeToEvents([
            'sales.spike',
            'cashflow.risk',
            'supplier.risk',
        ]);

        $this->onMessageReceived(function (AgentMessage $message) {
            $this->handleAgentMessage($message);
        });
    }

    protected function doExecuteTask(AgentTask $task): array
    {
        $taskType = $task->getTaskType();

        switch ($taskType) {
            case 'coordinate_agents':
                return $this->coordinateAgents($task);
            case 'resolve_conflicts':
                return $this->resolveConflicts($task);
            case 'approve_high_value':
                return $this->approveHighValue($task);
            case 'make_strategic_decision':
                return $this->makeStrategicDecision($task);
            case 'generate_ceo_summary':
                return $this->generateCEOSummary($task);
            case 'review_purchase':
                return $this->reviewPurchase($task);
            case 'ceo_approval_request':
                return $this->handleCEOApprovalRequest($task);
            default:
                throw new \Exception("Unknown task type: {$taskType}");
        }
    }

    protected function coordinateAgents(AgentTask $task): array
    {
        $agents = $task->get('agents', ['inventory-agent', 'purchase-agent', 'finance-agent']);
        $objective = $task->get('objective', 'Optimize inventory and purchase');

        $coordination = [
            'objective' => $objective,
            'involved_agents' => $agents,
            'coordination_id' => uniqid('coord_', true),
            'status' => 'in_progress',
            'started_at' => now()->toDateTimeString(),
        ];

        foreach ($agents as $agent) {
            $this->sendMessage(
                $agent,
                'ceo_coordination',
                [
                    'coordination_id' => $coordination['coordination_id'],
                    'objective' => $objective,
                    'priority' => 'high',
                ]
            );
        }

        return $coordination;
    }

    protected function resolveConflicts(AgentTask $task): array
    {
        $agentA = $task->get('agent_a');
        $agentB = $task->get('agent_b');
        $conflictType = $task->get('conflict_type', 'unknown');
        $conflictDetails = $task->get('conflict_details', []);

        $resolution = [
            'conflict_id' => uniqid('conflict_', true),
            'agent_a' => $agentA,
            'agent_b' => $agentB,
            'conflict_type' => $conflictType,
            'resolution' => 'CEO mediation applied',
            'resolved_at' => now()->toDateTimeString(),
        ];

        switch ($conflictType) {
            case 'purchase_vs_cashflow':
                $resolution['decision'] = 'Reduce purchase quantity by 30%';
                break;
            case 'inventory_vs_purchase':
                $resolution['decision'] = 'Split purchase into 2 orders';
                break;
            default:
                $resolution['decision'] = 'CEO final decision required';
        }

        $this->agentConversations[] = [
            'conflict_id' => $resolution['conflict_id'],
            'resolution' => $resolution,
        ];

        return $resolution;
    }

    protected function approveHighValue(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $amount = $task->get('amount', 0);
        $requestedBy = $task->get('requested_by', 'unknown');
        $reason = $task->get('reason', 'High value purchase');

        $decision = [
            'plan_id' => $planId,
            'amount' => $amount,
            'requested_by' => $requestedBy,
            'reason' => $reason,
            'approved' => $amount <= 10000,
            'approved_by' => $this->name,
            'approved_at' => now()->toDateTimeString(),
        ];

        $this->pendingDecisions[] = $decision;

        return $decision;
    }

    protected function makeStrategicDecision(AgentTask $task): array
    {
        $decisionType = $task->get('decision_type', 'unknown');
        $options = $task->get('options', []);
        $context = $task->get('context', []);

        $decision = [
            'strategic_decision_id' => uniqid('sdecision_', true),
            'decision_type' => $decisionType,
            'selected_option' => !empty($options) ? $options[0] ?? null : null,
            'options_considered' => $options,
            'context' => $context,
            'made_at' => now()->toDateTimeString(),
        ];

        switch ($decisionType) {
            case 'inventory_strategy':
                $decision['selected_option'] = 'balanced_inventory';
                $decision['rationale'] = 'Maintain balanced inventory with safety stock';
                break;
            case 'pricing_strategy':
                $decision['selected_option'] = 'competitive_pricing';
                $decision['rationale'] = 'Price competitively to maintain volume';
                break;
            default:
                $decision['rationale'] = 'CEO strategic decision';
        }

        return $decision;
    }

    protected function generateCEOSummary(AgentTask $task): array
    {
        $summary = [
            'summary_id' => uniqid('ceosum_', true),
            'generated_at' => now()->toDateTimeString(),
            'pending_decisions_count' => count($this->pendingDecisions),
            'agent_conversations_count' => count($this->agentConversations),
            'key_insights' => [],
            'recommended_actions' => [],
        ];

        if ($this->dataEngine) {
            try {
                $quickInsights = $this->dataEngine->getQuickInsights();
                $summary['key_insights'] = array_slice($quickInsights, 0, 5);
            } catch (\Exception $e) {
                // Ignore
            }
        }

        if ($this->memoryEngine) {
            try {
                $memoryInsights = $this->memoryEngine->getQuickInsights();
                $summary['key_insights'] = array_merge($summary['key_insights'], array_slice($memoryInsights, 0, 3));
            } catch (\Exception $e) {
                // Ignore
            }
        }

        return $summary;
    }

    protected function reviewPurchase(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $productName = $task->get('product_name', 'Unknown Product');
        $estimatedCost = $task->get('estimated_cost', 0);
        $canAfford = $task->get('can_afford', true);

        $review = [
            'plan_id' => $planId,
            'product_name' => $productName,
            'estimated_cost' => $estimatedCost,
            'can_afford' => $canAfford,
            'ceo_reviewed' => true,
            'ceo_recommendation' => $canAfford && $estimatedCost <= 5000 ? 'approve' : 'request_human_approval',
            'reviewed_at' => now()->toDateTimeString(),
        ];

        return $review;
    }

    protected function handleCEOApprovalRequest(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $estimatedCost = $task->get('estimated_cost', 0);
        $reason = $task->get('reason', 'High value purchase');
        $requestedBy = $task->get('requested_by', 'unknown');

        $decision = [
            'plan_id' => $planId,
            'estimated_cost' => $estimatedCost,
            'reason' => $reason,
            'requested_by' => $requestedBy,
            'ceo_decision' => $estimatedCost <= 10000 ? 'approve' : 'pending_human_approval',
            'decision_made_at' => now()->toDateTimeString(),
        ];

        $this->pendingDecisions[] = $decision;

        return $decision;
    }

    protected function handleAgentMessage(AgentMessage $message): void
    {
        $taskType = $message->getTaskType();

        switch ($taskType) {
            case 'review_purchase':
                $task = AgentTask::make(
                    'review_purchase',
                    $this->name,
                    $message->getPayload()
                );
                $this->executeTask($task);
                break;
            case 'ceo_approval_request':
                $task = AgentTask::make(
                    'ceo_approval_request',
                    $this->name,
                    $message->getPayload()
                );
                $this->executeTask($task);
                break;
        }
    }

    protected function onEventReceived($event): void
    {
        $eventName = $event->getName();

        switch ($eventName) {
            case 'sales.spike':
                $this->coordinateAgents(AgentTask::make(
                    'coordinate_agents',
                    $this->name,
                    ['agents' => ['inventory-agent', 'purchase-agent'], 'objective' => 'Respond to sales spike']
                ));
                break;
            case 'cashflow.risk':
                $this->makeStrategicDecision(AgentTask::make(
                    'make_strategic_decision',
                    $this->name,
                    ['decision_type' => 'cashflow_response']
                ));
                break;
        }
    }

    public function getPendingDecisions(): array
    {
        return $this->pendingDecisions;
    }

    public function getAgentConversations(): array
    {
        return $this->agentConversations;
    }
}
