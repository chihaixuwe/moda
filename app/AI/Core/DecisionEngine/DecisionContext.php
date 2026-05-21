<?php

namespace App\AI\Core\DecisionEngine;

use Carbon\Carbon;

class DecisionContext
{
    protected string $department;
    protected string $decisionType;
    protected string $priority;
    protected int $confidence;
    protected string $riskLevel;
    protected string $reason;
    protected ?string $recommendedAction;
    protected array $meta;
    protected ?int $tenantId;
    protected ?int $referenceId;
    protected ?string $referenceType;
    protected Carbon $createdAt;

    public function __construct(
        string $department,
        string $decisionType,
        string $priority,
        int $confidence,
        string $riskLevel,
        string $reason,
        ?string $recommendedAction = null,
        array $meta = [],
        ?int $tenantId = null,
        ?int $referenceId = null,
        ?string $referenceType = null
    ) {
        $this->department = $department;
        $this->decisionType = $decisionType;
        $this->priority = $priority;
        $this->confidence = $confidence;
        $this->riskLevel = $riskLevel;
        $this->reason = $reason;
        $this->recommendedAction = $recommendedAction;
        $this->meta = $meta;
        $this->tenantId = $tenantId;
        $this->referenceId = $referenceId;
        $this->referenceType = $referenceType;
        $this->createdAt = Carbon::now();
    }

    public function toArray(): array
    {
        return [
            'department' => $this->department,
            'decision' => $this->decisionType,
            'priority' => $this->priority,
            'confidence' => $this->confidence,
            'confidence_label' => DecisionConfidence::getLabel($this->confidence),
            'risk' => $this->riskLevel,
            'reason' => $this->reason,
            'recommended_action' => $this->recommendedAction,
            'meta' => $this->meta,
            'tenant_id' => $this->tenantId,
            'reference_id' => $this->referenceId,
            'reference_type' => $this->referenceType,
            'created_at' => $this->createdAt->toDateTimeString(),
            'action_required' => $this->requiresAction(),
            'can_auto_execute' => $this->canAutoExecute(),
            'requires_approval' => $this->requiresApproval(),
        ];
    }

    public function requiresAction(): bool
    {
        return DecisionConfidence::calculate($this->confidence) !== DecisionConfidence::ACTION_NO_ACTION;
    }

    public function canAutoExecute(): bool
    {
        return DecisionConfidence::canAutoExecute($this->confidence)
            && DecisionRiskAnalyzer::canAutoExecute($this->riskLevel);
    }

    public function requiresApproval(): bool
    {
        return DecisionRiskAnalyzer::requiresApproval($this->riskLevel)
            || !DecisionConfidence::canAutoExecute($this->confidence);
    }

    public function getDepartment(): string
    {
        return $this->department;
    }

    public function getDecisionType(): string
    {
        return $this->decisionType;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function getConfidence(): int
    {
        return $this->confidence;
    }

    public function getRiskLevel(): string
    {
        return $this->riskLevel;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getRecommendedAction(): ?string
    {
        return $this->recommendedAction;
    }

    public function getMeta(): array
    {
        return $this->meta;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function getPriorityWeight(): int
    {
        return DecisionPriority::getWeight($this->priority);
    }

    public function getRiskWeight(): int
    {
        return DecisionRiskAnalyzer::getWeight($this->riskLevel);
    }

    public function getSortScore(): int
    {
        return $this->getPriorityWeight() * 100 + $this->getRiskWeight() * 10 + (int)($this->confidence / 10);
    }
}
