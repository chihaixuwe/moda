<?php

namespace App\AI\Core\Actions;

use App\AI\Core\AIApprovalEngine;
use App\AI\Core\DecisionEngine\DecisionContext;
use App\AI\Core\DecisionEngine\DecisionResult;
use Illuminate\Support\Collection;

class ActionExecutor
{
    protected ?int $tenantId;
    protected AIApprovalEngine $approvalEngine;
    protected array $actionMap;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->approvalEngine = new AIApprovalEngine($tenantId);
        $this->actionMap = [
            'auto_restock' => AutoRestockAction::class,
            'auto_purchase_order' => AutoPurchaseOrderAction::class,
            'auto_transfer' => AutoTransferAction::class,
            'auto_finance_alert' => AutoFinanceAlertAction::class,
            'auto_customer_retention' => AutoCustomerRetentionAction::class,
        ];
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public function executeDecision(DecisionContext $decision): array
    {
        $evaluation = $this->approvalEngine->evaluate($decision);

        if ($evaluation['status'] === AIApprovalEngine::STATUS_AUTO_EXECUTED) {
            return $this->executeAction($decision);
        }

        return [
            'status' => $evaluation['status'],
            'decision_id' => $evaluation['decision_id'] ?? null,
            'message' => $evaluation['reason'],
            'requires_approval' => $evaluation['requires_approval'],
        ];
    }

    public function executeResult(DecisionResult $result): array
    {
        $executed = [];
        $pending = [];
        $failed = [];

        foreach ($result->getSortedDecisions() as $decision) {
            try {
                $outcome = $this->executeDecision($decision);
                if ($outcome['status'] === AIApprovalEngine::STATUS_AUTO_EXECUTED) {
                    $executed[] = $outcome;
                } elseif ($outcome['status'] === AIApprovalEngine::STATUS_PENDING) {
                    $pending[] = $outcome;
                }
            } catch (\Exception $e) {
                $failed[] = [
                    'decision' => $decision->toArray(),
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'executed' => $executed,
            'pending' => $pending,
            'failed' => $failed,
            'summary' => [
                'total' => $result->count(),
                'executed_count' => count($executed),
                'pending_count' => count($pending),
                'failed_count' => count($failed),
            ],
        ];
    }

    protected function executeAction(DecisionContext $decision): array
    {
        $decisionType = $decision->getDecisionType();
        $actionClass = $this->actionMap[$decisionType] ?? null;

        if (!$actionClass || !class_exists($actionClass)) {
            return [
                'status' => 'failed',
                'message' => "Unknown action type: {$decisionType}",
            ];
        }

        $action = new $actionClass($this->tenantId, $decision);

        if (!($action instanceof BaseAIAction)) {
            return [
                'status' => 'failed',
                'message' => "Action must extend BaseAIAction",
            ];
        }

        $result = $action->run();

        return array_merge($result, [
            'status' => AIApprovalEngine::STATUS_AUTO_EXECUTED,
            'decision_type' => $decisionType,
        ]);
    }

    public function registerAction(string $decisionType, string $actionClass): self
    {
        $this->actionMap[$decisionType] = $actionClass;
        return $this;
    }

    public function getAvailableActions(): array
    {
        return array_keys($this->actionMap);
    }
}
