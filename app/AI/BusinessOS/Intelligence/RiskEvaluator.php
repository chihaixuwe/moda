<?php

namespace App\AI\BusinessOS\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RiskEvaluator
{
    protected string $evaluatorId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RISK_LOW = 'low';
    public const RISK_MEDIUM = 'medium';
    public const RISK_HIGH = 'high';
    public const RISK_CRITICAL = 'critical';

    public function __construct(array $config = [])
    {
        $this->evaluatorId = uniqid('risk_evaluator_', true);
        $this->config = array_merge([
            'max_risk_tolerance' => 0.7,
            'max_capital_per_action' => 100000,
            'require_human_approval' => true,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEvaluatorId(): string
    {
        return $this->evaluatorId;
    }

    public function validate(array $decision, array $financialData = []): array
    {
        Log::info("[RiskEvaluator] Validating decision risk", [
            'evaluator_id' => $this->evaluatorId,
            'decision_id' => $decision['decision_id'] ?? 'unknown',
        ]);

        $validation = [
            'validation_id' => uniqid('validation_', true),
            'validated_at' => Carbon::now()->toDateTimeString(),
            'decision_id' => $decision['decision_id'] ?? 'unknown',
            'approved' => true,
            'risk_level' => self::RISK_LOW,
            'risk_score' => 0.0,
            'risk_factors' => [],
            'warnings' => [],
        ];

        $riskScore = 0.0;

        $action = $decision['action'] ?? 'unknown';
        $parameters = $decision['parameters'] ?? [];

        $actionRiskWeights = [
            BusinessDecisionEngine::ACTION_HOLD => 0.0,
            BusinessDecisionEngine::ACTION_PROMOTE => 0.2,
            BusinessDecisionEngine::ACTION_SCALE_SUPPLY => 0.3,
            BusinessDecisionEngine::ACTION_BUY_INVENTORY => 0.4,
            BusinessDecisionEngine::ACTION_INCREASE_PRICE => 0.5,
            BusinessDecisionEngine::ACTION_REDUCE_COST => 0.35,
        ];

        $riskScore += $actionRiskWeights[$action] ?? 0.5;

        $confidence = $decision['confidence'] ?? 0.5;
        $riskScore += (1 - $confidence) * 0.3;

        $amount = $parameters['amount'] ?? 0;
        if ($amount > $this->config['max_capital_per_action']) {
            $riskScore += 0.3;
            $validation['risk_factors'][] = "Capital amount exceeds limit: ¥{$amount}";
            $validation['warnings'][] = "Capital limit exceeded";
        }

        $cashBalance = $financialData['cash_balance'] ?? 0;
        if ($amount > $cashBalance * 0.5) {
            $riskScore += 0.4;
            $validation['risk_factors'][] = "Capital exceeds 50% of cash balance";
            $validation['warnings'][] = "High cash exposure";
        }

        $riskScore = min(1.0, max(0.0, $riskScore));
        $validation['risk_score'] = $riskScore;

        if ($riskScore >= 0.85) {
            $validation['risk_level'] = self::RISK_CRITICAL;
            $validation['approved'] = false;
            $validation['warnings'][] = "CRITICAL RISK - BLOCKED";
        } elseif ($riskScore >= 0.7) {
            $validation['risk_level'] = self::RISK_HIGH;
            $validation['approved'] = !$this->config['require_human_approval'];
            $validation['warnings'][] = "High risk - " . ($validation['approved'] ? 'auto-approved' : 'requires human approval');
        } elseif ($riskScore >= 0.4) {
            $validation['risk_level'] = self::RISK_MEDIUM;
            $validation['warnings'][] = "Medium risk";
        } else {
            $validation['risk_level'] = self::RISK_LOW;
        }

        $this->updatedAt = Carbon::now();

        Log::info("[RiskEvaluator] Risk validation complete", [
            'approved' => $validation['approved'],
            'risk_level' => $validation['risk_level'],
            'risk_score' => $riskScore,
        ]);

        return $validation;
    }

    public function toArray(): array
    {
        return [
            'evaluator_id' => $this->evaluatorId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Risk Evaluator】\n" .
               "Evaluator ID: {$this->evaluatorId}\n" .
               "Max Risk Tolerance: " . ($this->config['max_risk_tolerance'] * 100) . "%\n" .
               "Max Capital per Action: ¥{$this->config['max_capital_per_action']}\n";
    }
}
