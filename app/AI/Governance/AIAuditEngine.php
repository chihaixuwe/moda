<?php

namespace App\AI\Governance;

use App\AI\Core\DecisionEngine\DecisionContext;
use App\Models\AIAction;
use App\Models\AIDecision;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AIAuditEngine
{
    protected ?int $tenantId;
    protected array $auditLog;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->auditLog = [];
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public function logDecision(
        DecisionContext $decision,
        ?string $policyResult = null,
        ?array $policyChecks = null,
        ?int $approverId = null,
        ?string $approvalStatus = null
    ): AIDecision {
        $record = AIDecision::create([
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
            'policy_result' => $policyResult,
            'policy_checks' => $policyChecks,
            'approved_by' => $approverId,
            'approved_at' => $approvalStatus === 'approved' ? Carbon::now() : null,
            'rejected_by' => $approvalStatus === 'rejected' ? $approverId : null,
            'rejected_at' => $approvalStatus === 'rejected' ? Carbon::now() : null,
            'status' => $this->mapDecisionStatus($approvalStatus ?? $policyResult),
        ]);

        $this->auditLog[] = [
            'type' => 'decision',
            'decision_id' => $record->id,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::channel('ai_audit')->info("AI Decision Logged", [
            'tenant_id' => $this->tenantId,
            'decision_id' => $record->id,
            'decision_type' => $decision->getDecisionType(),
            'confidence' => $decision->getConfidence(),
            'risk_level' => $decision->getRiskLevel(),
        ]);

        return $record;
    }

    public function logAction(
        AIAction $action,
        ?DecisionContext $decision = null,
        ?array $outcome = null
    ): void {
        $this->auditLog[] = [
            'type' => 'action',
            'action_id' => $action->id,
            'action_type' => $action->action_type,
            'outcome' => $outcome,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::channel('ai_audit')->info("AI Action Executed", [
            'tenant_id' => $this->tenantId,
            'action_id' => $action->id,
            'action_type' => $action->action_type,
            'status' => $action->status,
        ]);
    }

    public function logPolicyViolation(
        string $violationType,
        string $reason,
        ?DecisionContext $decision = null,
        ?array $context = null
    ): void {
        $this->auditLog[] = [
            'type' => 'policy_violation',
            'violation_type' => $violationType,
            'reason' => $reason,
            'decision' => $decision?->toArray(),
            'context' => $context,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::channel('ai_audit')->warning("AI Policy Violation", [
            'tenant_id' => $this->tenantId,
            'violation_type' => $violationType,
            'reason' => $reason,
        ]);
    }

    public function logLearning(
        string $learningType,
        string $description,
        ?array $data = null
    ): void {
        $this->auditLog[] = [
            'type' => 'learning',
            'learning_type' => $learningType,
            'description' => $description,
            'data' => $data,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::channel('ai_audit')->info("AI Learning Event", [
            'tenant_id' => $this->tenantId,
            'learning_type' => $learningType,
            'description' => $description,
        ]);
    }

    public function logOverride(
        string $overrideType,
        int $userId,
        string $reason,
        ?array $details = null
    ): void {
        $this->auditLog[] = [
            'type' => 'human_override',
            'override_type' => $overrideType,
            'user_id' => $userId,
            'reason' => $reason,
            'details' => $details,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::channel('ai_audit')->info("Human Override", [
            'tenant_id' => $this->tenantId,
            'override_type' => $overrideType,
            'user_id' => $userId,
            'reason' => $reason,
        ]);
    }

    public function explainDecision(int $decisionId): ?array
    {
        $decision = AIDecision::find($decisionId);

        if (!$decision) {
            return null;
        }

        return [
            'decision_id' => $decision->id,
            'who_made' => "AI - {$decision->department}",
            'why' => $decision->reason,
            'what_data' => $decision->meta,
            'confidence' => $decision->confidence,
            'risk_level' => $decision->risk_level,
            'what_happened' => $decision->status,
            'when' => $decision->created_at->toDateTimeString(),
            'policy_checks' => $decision->policy_checks,
            'full_audit' => $decision->toArray(),
        ];
    }

    public function explainAction(int $actionId): ?array
    {
        $action = AIAction::find($actionId);

        if (!$action) {
            return null;
        }

        $details = $action->details ?? [];

        return [
            'action_id' => $action->id,
            'action_type' => $action->action_type,
            'based_on_decision' => $details['decision'] ?? null,
            'what_executed' => $details['result'] ?? null,
            'status' => $action->status,
            'when' => $action->created_at->toDateTimeString(),
            'error' => $details['error'] ?? null,
            'full_audit' => $action->toArray(),
        ];
    }

    public function getAuditTrail(?Carbon $from = null, ?Carbon $to = null, ?string $type = null): array
    {
        $query = AIDecision::query()
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->when($from, fn($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn($q) => $q->where('created_at', '<=', $to))
            ->orderByDesc('created_at');

        $decisions = $query->get()->map(function ($d) {
            return [
                'type' => 'decision',
                'id' => $d->id,
                'decision_type' => $d->decision_type,
                'department' => $d->department,
                'confidence' => $d->confidence,
                'risk_level' => $d->risk_level,
                'status' => $d->status,
                'created_at' => $d->created_at->toDateTimeString(),
            ];
        })->toArray();

        return $decisions;
    }

    protected function mapDecisionStatus(?string $status): string
    {
        return match ($status) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'deny' => 'denied',
            'require_approval' => 'pending',
            default => 'pending',
        };
    }

    public function toText(): string
    {
        $text = "【AI 审计系统】\n\n";

        $text .= "✅ 所有 AI 决策和动作可追踪\n";
        $text .= "✅ 记录：谁决策、为什么、依据什么、执行了什么、结果如何\n";
        $text .= "✅ 支持决策追溯、审计日志、政策违规记录\n\n";

        $text .= "功能：\n";
        $text .= "  • logDecision() - 记录 AI 决策\n";
        $text .= "  • logAction() - 记录 AI 动作\n";
        $text .= "  • explainDecision() - 解释决策原因\n";
        $text .= "  • explainAction() - 解释执行结果\n";
        $text .= "  • logPolicyViolation() - 记录政策违规\n";
        $text .= "  • logLearning() - 记录学习事件\n";
        $text .= "  • logOverride() - 记录人工接管\n";

        return $text;
    }
}
