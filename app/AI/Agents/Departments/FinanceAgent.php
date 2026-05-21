<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;
use App\AI\Agents\Core\AgentResponse;
use App\AI\Agents\Core\AgentMessage;
use App\AI\EventBus\Events\CashflowRiskEvent;

class FinanceAgent extends BaseAgent
{
    protected string $name = 'finance-agent';
    protected string $description = '负责现金流检查、风险审批、预算限制的 Agent';
    protected array $capabilities = [
        'check_cashflow',
        'approve_purchase',
        'check_budget',
        'analyze_financial_risk',
        'request_ceo_approval',
    ];

    public function __construct(
        ?int $tenantId = null,
        ?\App\AI\Core\DataEngine\DataEngine $dataEngine = null,
        ?\App\AI\Memory\MemoryEngine $memoryEngine = null,
        ?\App\AI\Agents\Core\AgentRegistry $agentRegistry = null
    ) {
        parent::__construct($tenantId, $dataEngine, $memoryEngine, $agentRegistry);

        $this->subscribeToEvents([
            'cashflow.risk',
        ]);

        $this->onMessageReceived(function (AgentMessage $message) {
            $this->handleAgentMessage($message);
        });
    }

    protected function doExecuteTask(AgentTask $task): array
    {
        $taskType = $task->getTaskType();

        switch ($taskType) {
            case 'check_cashflow':
                return $this->checkCashflow($task);
            case 'approve_purchase':
                return $this->approvePurchase($task);
            case 'check_budget':
                return $this->checkBudget($task);
            case 'analyze_financial_risk':
                return $this->analyzeFinancialRisk($task);
            case 'request_ceo_approval':
                return $this->requestCEOApproval($task);
            default:
                throw new \Exception("Unknown task type: {$taskType}");
        }
    }

    protected function checkCashflow(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $estimatedCost = $task->get('estimated_cost', 0);
        $productName = $task->get('product_name', 'Unknown Product');

        $currentCash = $task->get('current_cash', 50000);
        $pendingPayables = $task->get('pending_payables', 10000);
        $pendingReceivables = $task->get('pending_receivables', 15000);

        if ($this->dataEngine) {
            try {
                $financeStats = $this->dataEngine->finance()->getFinanceStats();
                $currentCash = $financeStats['current_cash'] ?? $currentCash;
            } catch (\Exception $e) {
                // Ignore
            }
        }

        $netCashflow = $currentCash + $pendingReceivables - $pendingPayables;
        $cashRatio = $pendingPayables > 0 ? $currentCash / $pendingPayables : 999;

        $canAfford = $estimatedCost <= $netCashflow * 0.3;

        $result = [
            'plan_id' => $planId,
            'product_name' => $productName,
            'estimated_cost' => $estimatedCost,
            'current_cash' => $currentCash,
            'pending_payables' => $pendingPayables,
            'pending_receivables' => $pendingReceivables,
            'net_cashflow' => $netCashflow,
            'cash_ratio' => round($cashRatio, 2),
            'can_afford' => $canAfford,
            'needs_ceo_approval' => !$canAfford || $estimatedCost > 5000,
            'risk_level' => $canAfford ? 'low' : 'high',
            'checked_at' => now()->toDateTimeString(),
        ];

        if ($result['needs_ceo_approval']) {
            $this->sendMessage(
                'ceo-agent',
                'review_purchase',
                array_merge($result, ['requested_by' => $this->name])
            );
        }

        return $result;
    }

    protected function approvePurchase(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $estimatedCost = $task->get('estimated_cost', 0);

        $cashflowCheck = $this->checkCashflow($task);

        if ($cashflowCheck['can_afford'] && !$cashflowCheck['needs_ceo_approval']) {
            return [
                'plan_id' => $planId,
                'approved' => true,
                'approved_by' => $this->name,
                'approved_at' => now()->toDateTimeString(),
                'estimated_cost' => $estimatedCost,
            ];
        }

        return [
            'plan_id' => $planId,
            'approved' => false,
            'reason' => $cashflowCheck['needs_ceo_approval']
                ? 'Needs CEO approval'
                : 'Insufficient cashflow',
            'needs_ceo_approval' => $cashflowCheck['needs_ceo_approval'],
        ];
    }

    protected function checkBudget(AgentTask $task): array
    {
        $department = $task->get('department', 'all');
        $period = $task->get('period', 'monthly');
        $requestedAmount = $task->get('requested_amount', 0);

        $budgets = [
            'inventory' => 50000,
            'purchase' => 100000,
            'marketing' => 10000,
            'operations' => 20000,
        ];

        $totalBudget = $budgets[$department] ?? array_sum($budgets);
        $usedBudget = $task->get('used_budget', $totalBudget * 0.5);
        $remainingBudget = $totalBudget - $usedBudget;

        return [
            'department' => $department,
            'period' => $period,
            'total_budget' => $totalBudget,
            'used_budget' => $usedBudget,
            'remaining_budget' => $remainingBudget,
            'utilization_percent' => round(($usedBudget / $totalBudget) * 100, 1),
            'requested_amount' => $requestedAmount,
            'can_approve' => $requestedAmount <= $remainingBudget,
        ];
    }

    protected function analyzeFinancialRisk(AgentTask $task): array
    {
        $risks = [
            'cashflow_risk' => 'low',
            'profit_risk' => 'low',
            'budget_risk' => 'low',
            'overall_risk' => 'low',
            'risk_details' => [],
        ];

        if ($this->dataEngine) {
            try {
                $financeStats = $this->dataEngine->finance()->getFinanceStats();
                $grossMargin = $financeStats['gross_margin'] ?? 0.3;

                if ($grossMargin < 0.1) {
                    $risks['profit_risk'] = 'critical';
                    $risks['overall_risk'] = 'critical';
                    $risks['risk_details'][] = 'Gross margin too low';
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }

        return $risks;
    }

    protected function requestCEOApproval(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $estimatedCost = $task->get('estimated_cost', 0);
        $reason = $task->get('reason', 'High value purchase');

        $this->sendMessage(
            'ceo-agent',
            'ceo_approval_request',
            [
                'plan_id' => $planId,
                'estimated_cost' => $estimatedCost,
                'reason' => $reason,
                'requested_by' => $this->name,
                'requested_at' => now()->toDateTimeString(),
            ]
        );

        return [
            'ceo_approval_request_sent' => true,
            'to_agent' => 'ceo-agent',
            'plan_id' => $planId,
            'estimated_cost' => $estimatedCost,
        ];
    }

    protected function handleAgentMessage(AgentMessage $message): void
    {
        $taskType = $message->getTaskType();

        if ($taskType === 'check_cashflow') {
            $task = AgentTask::make(
                'check_cashflow',
                $this->name,
                $message->getPayload()
            );
            $this->executeTask($task);
        } elseif ($taskType === 'approve_purchase') {
            $task = AgentTask::make(
                'approve_purchase',
                $this->name,
                $message->getPayload()
            );
            $this->executeTask($task);
        }
    }

    protected function onEventReceived($event): void
    {
        if ($event instanceof CashflowRiskEvent) {
            $task = AgentTask::make(
                'analyze_financial_risk',
                $this->name,
                $event->getPayload()
            );
            $this->executeTask($task);
        }
    }
}
