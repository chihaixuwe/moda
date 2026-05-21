<?php

namespace App\AI\Executive;

use App\AI\Core\BaseAIManager;
use App\AI\Core\DecisionEngine\DecisionEngine;
use App\AI\Core\DecisionEngine\DecisionPriority;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Core\DecisionEngine\DecisionContext;
use App\Models\AIAlert;

class CEOAIManager extends BaseAIManager
{
    protected array $departmentAnalyses;
    protected DecisionResult $decisionResult;
    protected ?int $tenantId;

    public function __construct(array $departmentAnalyses = [], ?int $tenantId = null)
    {
        $this->departmentAnalyses = $departmentAnalyses;
        $this->tenantId = $tenantId;
        $this->decisionResult = new DecisionResult($tenantId);
    }

    public function analyze(): array
    {
        foreach ($this->departmentAnalyses as $analysis) {
            if (isset($analysis['decision_result']) && $analysis['decision_result'] instanceof DecisionResult) {
                $this->decisionResult->addDecisions(
                    $analysis['decision_result']->getDecisions()->all()
                );
            }
        }

        $sortedDecisions = $this->decisionResult->getSortedDecisions();

        $criticalCount = $this->decisionResult->getDecisionsByPriority(DecisionPriority::CRITICAL)->count();
        $highCount = $this->decisionResult->getDecisionsByPriority(DecisionPriority::HIGH)->count();
        $approvalCount = $this->decisionResult->getApprovalRequiredDecisions()->count();
        $autoCount = $this->decisionResult->getAutoExecutableDecisions()->count();

        $ceoView = $this->decisionResult->toCEOView();

        AIAlert::create([
            'tenant_id' => $this->tenantId,
            'title' => 'AI 总经理今日决策汇总',
            'message' => $ceoView['summary'],
            'severity' => $criticalCount > 0 ? 'warning' : 'info',
            'meta' => [
                'critical_decisions' => $criticalCount,
                'high_decisions' => $highCount,
                'approval_required' => $approvalCount,
                'auto_executable' => $autoCount,
            ],
        ]);

        return [
            'department' => 'Executive AI',
            'company_risk' => $criticalCount > 0 ? 'elevated' : 'normal',
            'message' => $ceoView['summary'],
            'total_decisions' => $this->decisionResult->count(),
            'critical_count' => $criticalCount,
            'high_count' => $highCount,
            'medium_count' => $this->decisionResult->getDecisionsByPriority(DecisionPriority::MEDIUM)->count(),
            'low_count' => $this->decisionResult->getDecisionsByPriority(DecisionPriority::LOW)->count(),
            'approval_required' => $approvalCount,
            'auto_executable' => $autoCount,
            'ceo_view' => $ceoView,
            'decision_result' => $this->decisionResult,
        ];
    }

    public function getCEOView(): array
    {
        return $this->decisionResult->toCEOView();
    }

    public function getDecisionResult(): DecisionResult
    {
        return $this->decisionResult;
    }

    public function actions(): array
    {
        return [
            'coordinate_ai_departments',
            'publish_executive_tasks',
            'raise_company_alerts',
        ];
    }

    public function report(): array
    {
        return [
            'summary' => 'AI 总经理已形成本次企业经营结论',
            'generated_at' => now(),
            'ceo_view' => $this->getCEOView(),
        ];
    }

    public function executeActions(array $analysis = []): array
    {
        $actions = [];

        if (isset($analysis['decision_result']) && $analysis['decision_result'] instanceof DecisionResult) {
            $autoExecutable = $analysis['decision_result']->getAutoExecutableDecisions();
            foreach ($autoExecutable as $decision) {
                $actions[] = $decision->getDecisionType();
            }
        }

        return array_merge($actions, [
            'notify_inventory_ai',
            'notify_purchase_ai',
            'draft_executive_decision',
        ]);
    }
}
