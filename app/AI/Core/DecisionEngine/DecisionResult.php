<?php

namespace App\AI\Core\DecisionEngine;

use Illuminate\Support\Collection;

class DecisionResult
{
    protected Collection $decisions;
    protected ?int $tenantId;
    protected Carbon $generatedAt;

    public function __construct(?int $tenantId = null)
    {
        $this->decisions = new Collection();
        $this->tenantId = $tenantId;
        $this->generatedAt = Carbon::now();
    }

    public function addDecision(DecisionContext $decision): self
    {
        $this->decisions->push($decision);
        return $this;
    }

    public function addDecisions(array $decisions): self
    {
        foreach ($decisions as $decision) {
            if ($decision instanceof DecisionContext) {
                $this->addDecision($decision);
            }
        }
        return $this;
    }

    public function getDecisions(): Collection
    {
        return $this->decisions;
    }

    public function getSortedDecisions(): Collection
    {
        return $this->decisions->sortByDesc(function (DecisionContext $decision) {
            return $decision->getSortScore();
        })->values();
    }

    public function getDecisionsByPriority(string $priority): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) use ($priority) {
            return $decision->getPriority() === $priority;
        })->values();
    }

    public function getDecisionsByDepartment(string $department): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) use ($department) {
            return $decision->getDepartment() === $department;
        })->values();
    }

    public function getDecisionsByRisk(string $riskLevel): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) use ($riskLevel) {
            return $decision->getRiskLevel() === $riskLevel;
        })->values();
    }

    public function getAutoExecutableDecisions(): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) {
            return $decision->canAutoExecute();
        })->values();
    }

    public function getApprovalRequiredDecisions(): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) {
            return $decision->requiresApproval();
        })->values();
    }

    public function getActionableDecisions(): Collection
    {
        return $this->decisions->filter(function (DecisionContext $decision) {
            return $decision->requiresAction();
        })->values();
    }

    public function count(): int
    {
        return $this->decisions->count();
    }

    public function isEmpty(): bool
    {
        return $this->decisions->isEmpty();
    }

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'generated_at' => $this->generatedAt->toDateTimeString(),
            'total_decisions' => $this->count(),
            'actionable_decisions' => $this->getActionableDecisions()->count(),
            'auto_executable' => $this->getAutoExecutableDecisions()->count(),
            'approval_required' => $this->getApprovalRequiredDecisions()->count(),
            'by_priority' => [
                DecisionPriority::CRITICAL => $this->getDecisionsByPriority(DecisionPriority::CRITICAL)->count(),
                DecisionPriority::HIGH => $this->getDecisionsByPriority(DecisionPriority::HIGH)->count(),
                DecisionPriority::MEDIUM => $this->getDecisionsByPriority(DecisionPriority::MEDIUM)->count(),
                DecisionPriority::LOW => $this->getDecisionsByPriority(DecisionPriority::LOW)->count(),
            ],
            'by_risk' => [
                DecisionRiskAnalyzer::RISK_CRITICAL => $this->getDecisionsByRisk(DecisionRiskAnalyzer::RISK_CRITICAL)->count(),
                DecisionRiskAnalyzer::RISK_HIGH => $this->getDecisionsByRisk(DecisionRiskAnalyzer::RISK_HIGH)->count(),
                DecisionRiskAnalyzer::RISK_MEDIUM => $this->getDecisionsByRisk(DecisionRiskAnalyzer::RISK_MEDIUM)->count(),
                DecisionRiskAnalyzer::RISK_LOW => $this->getDecisionsByRisk(DecisionRiskAnalyzer::RISK_LOW)->count(),
            ],
            'sorted_decisions' => $this->getSortedDecisions()->map(function (DecisionContext $decision) {
                return $decision->toArray();
            })->toArray(),
        ];
    }

    public function toCEOView(): array
    {
        $sorted = $this->getSortedDecisions();

        return [
            'summary' => $this->generateCEOSummary(),
            'top_decisions' => $sorted->take(10)->map(function (DecisionContext $decision) {
                return [
                    'priority' => $decision->getPriority(),
                    'department' => $decision->getDepartment(),
                    'decision' => $decision->getDecisionType(),
                    'reason' => $decision->getReason(),
                    'risk' => $decision->getRiskLevel(),
                    'requires_approval' => $decision->requiresApproval(),
                ];
            })->toArray(),
            'stats' => $this->toArray(),
        ];
    }

    protected function generateCEOSummary(): string
    {
        $criticalCount = $this->getDecisionsByPriority(DecisionPriority::CRITICAL)->count();
        $highCount = $this->getDecisionsByPriority(DecisionPriority::HIGH)->count();
        $autoCount = $this->getAutoExecutableDecisions()->count();
        $approvalCount = $this->getApprovalRequiredDecisions()->count();

        $parts = [];

        if ($criticalCount > 0) {
            $parts[] = "发现 {$criticalCount} 个紧急事项需要关注";
        }

        if ($highCount > 0) {
            $parts[] = "有 {$highCount} 个高优先级事项";
        }

        if ($autoCount > 0) {
            $parts[] = "AI 将自动执行 {$autoCount} 个低风险任务";
        }

        if ($approvalCount > 0) {
            $parts[] = "需要您审批 {$approvalCount} 个高风险决策";
        }

        if (empty($parts)) {
            return '今日企业运营正常，无特殊决策事项。';
        }

        return implode('。', $parts) . '。';
    }
}
