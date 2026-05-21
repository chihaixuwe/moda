<?php

namespace App\AI\Core\DecisionEngine;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;

class DecisionEngine
{
    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected DecisionResult $result;

    protected ?string $currentDepartment;
    protected ?string $currentDecisionType;
    protected ?string $currentPriority;
    protected ?int $currentConfidence;
    protected ?string $currentRiskLevel;
    protected ?string $currentReason;
    protected ?string $currentRecommendedAction;
    protected array $currentMeta;
    protected ?int $currentReferenceId;
    protected ?string $currentReferenceType;

    public function __construct(?int $tenantId = null, ?DataEngine $dataEngine = null, ?MemoryEngine $memoryEngine = null)
    {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
        $this->result = new DecisionResult($tenantId);
        $this->reset();
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public static function inventory(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('inventory');
    }

    public static function purchase(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('purchase');
    }

    public static function finance(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('finance');
    }

    public static function sales(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('sales');
    }

    public static function customer(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('customer');
    }

    public static function operations(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('operations');
    }

    public static function ceo(?int $tenantId = null): self
    {
        return (new self($tenantId))->department('ceo');
    }

    public function department(string $department): self
    {
        $this->currentDepartment = $department;
        return $this;
    }

    public function decision(string $decisionType): self
    {
        $this->currentDecisionType = $decisionType;
        return $this;
    }

    public function priority(string $priority): self
    {
        $this->currentPriority = $priority;
        return $this;
    }

    public function critical(): self
    {
        return $this->priority(DecisionPriority::CRITICAL);
    }

    public function high(): self
    {
        return $this->priority(DecisionPriority::HIGH);
    }

    public function medium(): self
    {
        return $this->priority(DecisionPriority::MEDIUM);
    }

    public function low(): self
    {
        return $this->priority(DecisionPriority::LOW);
    }

    public function confidence(int $confidence): self
    {
        $this->currentConfidence = $confidence;
        return $this;
    }

    public function risk(string $riskLevel): self
    {
        $this->currentRiskLevel = $riskLevel;
        return $this;
    }

    public function lowRisk(): self
    {
        return $this->risk(DecisionRiskAnalyzer::RISK_LOW);
    }

    public function mediumRisk(): self
    {
        return $this->risk(DecisionRiskAnalyzer::RISK_MEDIUM);
    }

    public function highRisk(): self
    {
        return $this->risk(DecisionRiskAnalyzer::RISK_HIGH);
    }

    public function criticalRisk(): self
    {
        return $this->risk(DecisionRiskAnalyzer::RISK_CRITICAL);
    }

    public function reason(string $reason): self
    {
        $this->currentReason = $reason;
        return $this;
    }

    public function recommendedAction(string $action): self
    {
        $this->currentRecommendedAction = $action;
        return $this;
    }

    public function meta(array $meta): self
    {
        $this->currentMeta = array_merge($this->currentMeta, $meta);
        return $this;
    }

    public function reference(?int $id, ?string $type = null): self
    {
        $this->currentReferenceId = $id;
        $this->currentReferenceType = $type;
        return $this;
    }

    public function build(): DecisionContext
    {
        $decision = new DecisionContext(
            $this->currentDepartment ?? 'general',
            $this->currentDecisionType ?? 'unknown',
            $this->currentPriority ?? DecisionPriority::MEDIUM,
            $this->currentConfidence ?? 50,
            $this->currentRiskLevel ?? DecisionRiskAnalyzer::RISK_MEDIUM,
            $this->currentReason ?? '',
            $this->currentRecommendedAction,
            $this->currentMeta,
            $this->tenantId,
            $this->currentReferenceId,
            $this->currentReferenceType
        );

        $this->reset();

        return $decision;
    }

    public function makeDecision(): DecisionContext
    {
        $decision = $this->build();
        $this->result->addDecision($decision);
        return $decision;
    }

    public function addDecision(DecisionContext $decision): self
    {
        $this->result->addDecision($decision);
        return $this;
    }

    public function getResult(): DecisionResult
    {
        return $this->result;
    }

    public function reset(): self
    {
        $this->currentDepartment = null;
        $this->currentDecisionType = null;
        $this->currentPriority = null;
        $this->currentConfidence = null;
        $this->currentRiskLevel = null;
        $this->currentReason = null;
        $this->currentRecommendedAction = null;
        $this->currentMeta = [];
        $this->currentReferenceId = null;
        $this->currentReferenceType = null;
        return $this;
    }

    public function setDataEngine(DataEngine $dataEngine): self
    {
        $this->dataEngine = $dataEngine;
        return $this;
    }

    public function setMemoryEngine(MemoryEngine $memoryEngine): self
    {
        $this->memoryEngine = $memoryEngine;
        return $this;
    }

    public function getDataEngine(): ?DataEngine
    {
        return $this->dataEngine;
    }

    public function getMemoryEngine(): ?MemoryEngine
    {
        return $this->memoryEngine;
    }
}
