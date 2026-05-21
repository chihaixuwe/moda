<?php

namespace App\AI\Executive;

use App\AI\Core\AIApprovalEngine;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\Models\AIDecision;
use Carbon\Carbon;

class CEOApprovalCenter
{
    protected ?int $tenantId;
    protected AIApprovalEngine $approvalEngine;
    protected ?DecisionResult $decisionResult;

    public function __construct(
        ?int $tenantId = null,
        ?DecisionResult $decisionResult = null
    ) {
        $this->tenantId = $tenantId;
        $this->approvalEngine = new AIApprovalEngine($tenantId);
        $this->decisionResult = $decisionResult;
    }

    public static function make(
        ?int $tenantId = null,
        ?DecisionResult $decisionResult = null
    ): self {
        return new self($tenantId, $decisionResult);
    }

    public function getApprovalDashboard(): array
    {
        $pendingDecisions = $this->approvalEngine->getPendingDecisions();
        $pendingCount = $this->approvalEngine->getPendingCount();

        $byPriority = [
            'critical' => [],
            'high' => [],
            'medium' => [],
            'low' => [],
        ];

        $byDepartment = [];

        foreach ($pendingDecisions as $decision) {
            $priority = $decision['priority'] ?? 'medium';
            $department = $decision['department'] ?? 'general';

            if (isset($byPriority[$priority])) {
                $byPriority[$priority][] = $decision;
            }

            if (!isset($byDepartment[$department])) {
                $byDepartment[$department] = [];
            }
            $byDepartment[$department][] = $decision;
        }

        return [
            'pending_count' => $pendingCount,
            'critical_count' => count($byPriority['critical']),
            'high_count' => count($byPriority['high']),
            'by_priority' => $byPriority,
            'by_department' => $byDepartment,
            'decisions' => $pendingDecisions,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function approve(int $decisionId, ?int $approverId = null, ?string $notes = null): array
    {
        return $this->approvalEngine->approve($decisionId, $approverId, $notes);
    }

    public function reject(int $decisionId, ?int $rejectorId = null, ?string $reason = null): array
    {
        return $this->approvalEngine->reject($decisionId, $rejectorId, $reason);
    }

    public function batchApprove(array $decisionIds, ?int $approverId = null): array
    {
        $results = [];

        foreach ($decisionIds as $decisionId) {
            try {
                $results[$decisionId] = $this->approve($decisionId, $approverId);
            } catch (\Exception $e) {
                $results[$decisionId] = [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    public function getQuickApprovals(): array
    {
        $dashboard = $this->getApprovalDashboard();

        return [
            'total_pending' => $dashboard['pending_count'],
            'critical_pending' => $dashboard['critical_count'],
            'high_pending' => $dashboard['high_count'],
            'recommended_actions' => $this->getRecommendedActions($dashboard),
        ];
    }

    protected function getRecommendedActions(array $dashboard): array
    {
        $actions = [];

        if ($dashboard['critical_count'] > 0) {
            $actions[] = [
                'priority' => 'urgent',
                'message' => "有 {$dashboard['critical_count']} 个紧急决策需要立即处理",
                'type' => 'critical',
            ];
        }

        if ($dashboard['high_count'] > 0) {
            $actions[] = [
                'priority' => 'high',
                'message' => "有 {$dashboard['high_count']} 个高优先级决策待审批",
                'type' => 'high',
            ];
        }

        if ($dashboard['pending_count'] === 0) {
            $actions[] = [
                'priority' => 'info',
                'message' => "今日无待审批决策，运营正常",
                'type' => 'clear',
            ];
        }

        return $actions;
    }

    public function toText(): string
    {
        $dashboard = $this->getQuickApprovals();

        $text = "【审批中心】\n\n";

        $text .= "待审批总数：{$dashboard['total_pending']}\n";
        $text .= "紧急事项：{$dashboard['critical_pending']}\n";
        $text .= "高优先级：{$dashboard['high_pending']}\n\n";

        foreach ($dashboard['recommended_actions'] as $action) {
            $text .= "• {$action['message']}\n";
        }

        return $text;
    }
}
