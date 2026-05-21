<?php

namespace App\AI\Core;

use App\AI\Core\DecisionEngine\DecisionContext;
use App\AI\Core\DecisionEngine\DecisionConfidence;
use App\AI\Core\DecisionEngine\DecisionRiskAnalyzer;
use App\Models\AIDecision;
use Carbon\Carbon;

class AIApprovalEngine
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_AUTO_EXECUTED = 'auto_executed';

    protected ?int $tenantId;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public function evaluate(DecisionContext $decision): array
    {
        $confidence = $decision->getConfidence();
        $riskLevel = $decision->getRiskLevel();
        $action = DecisionConfidence::calculate($confidence);

        $canAutoExecute = $decision->canAutoExecute();
        $requiresApproval = $decision->requiresApproval();

        $status = $this->determineStatus($confidence, $riskLevel, $canAutoExecute, $requiresApproval);

        $record = $this->recordDecision($decision, $status, $action);

        return [
            'decision_id' => $record->id ?? null,
            'status' => $status,
            'action' => $action,
            'can_auto_execute' => $canAutoExecute,
            'requires_approval' => $requiresApproval,
            'confidence' => $confidence,
            'confidence_label' => DecisionConfidence::getLabel($confidence),
            'risk_level' => $riskLevel,
            'reason' => $this->generateReason($confidence, $riskLevel, $status),
        ];
    }

    protected function determineStatus(int $confidence, string $riskLevel, bool $canAutoExecute, bool $requiresApproval): string
    {
        if ($canAutoExecute && !$requiresApproval) {
            return self::STATUS_AUTO_EXECUTED;
        }

        if ($requiresApproval) {
            return self::STATUS_PENDING;
        }

        if (DecisionConfidence::shouldRequestConfirm($confidence)) {
            return self::STATUS_PENDING;
        }

        if (DecisionConfidence::isSuggestOnly($confidence)) {
            return self::STATUS_PENDING;
        }

        return self::STATUS_PENDING;
    }

    protected function generateReason(int $confidence, string $riskLevel, string $status): string
    {
        switch ($status) {
            case self::STATUS_AUTO_EXECUTED:
                return "置信度 {$confidence}%，风险 {$riskLevel}，AI 自动执行";
            case self::STATUS_PENDING:
                if ($riskLevel === DecisionRiskAnalyzer::RISK_HIGH || $riskLevel === DecisionRiskAnalyzer::RISK_CRITICAL) {
                    return "风险等级 {$riskLevel}，需要老板审批";
                }
                if ($confidence < DecisionConfidence::CONFIDENCE_AUTO_EXECUTE_MIN) {
                    return "置信度 {$confidence}%，请求老板确认";
                }
                return "等待审批";
            default:
                return "未知状态";
        }
    }

    protected function recordDecision(DecisionContext $decision, string $status, string $action): ?AIDecision
    {
        return AIDecision::create([
            'tenant_id' => $this->tenantId,
            'department' => $decision->getDepartment(),
            'decision_type' => $decision->getDecisionType(),
            'priority' => $decision->getPriority(),
            'confidence' => $decision->getConfidence(),
            'risk_level' => $decision->getRiskLevel(),
            'reason' => $decision->getReason(),
            'recommended_action' => $decision->getRecommendedAction(),
            'meta' => $decision->getMeta(),
            'reference_type' => $decision->getReferenceType(),
            'reference_id' => $decision->getReferenceId(),
            'status' => $status,
            'action' => $action,
        ]);
    }

    public function approve(int $decisionId, ?int $approverId = null, ?string $notes = null): array
    {
        $decision = AIDecision::find($decisionId);
        if (!$decision) {
            throw new \Exception('Decision not found');
        }

        $decision->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $approverId,
            'approved_at' => Carbon::now(),
            'approval_notes' => $notes,
        ]);

        return [
            'success' => true,
            'decision_id' => $decisionId,
            'status' => self::STATUS_APPROVED,
            'message' => '决策已批准',
        ];
    }

    public function reject(int $decisionId, ?int $rejectorId = null, ?string $reason = null): array
    {
        $decision = AIDecision::find($decisionId);
        if (!$decision) {
            throw new \Exception('Decision not found');
        }

        $decision->update([
            'status' => self::STATUS_REJECTED,
            'rejected_by' => $rejectorId,
            'rejected_at' => Carbon::now(),
            'rejection_reason' => $reason,
        ]);

        return [
            'success' => true,
            'decision_id' => $decisionId,
            'status' => self::STATUS_REJECTED,
            'message' => '决策已拒绝',
        ];
    }

    public function getPendingDecisions(): array
    {
        return AIDecision::where('status', self::STATUS_PENDING)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getPendingCount(): int
    {
        return AIDecision::where('status', self::STATUS_PENDING)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->count();
    }
}
