<?php

namespace App\AI\Governance;

use App\AI\Core\DecisionEngine\DecisionContext;
use App\AI\Core\DecisionEngine\DecisionRiskAnalyzer;
use Carbon\Carbon;

class AIPolicyEngine
{
    public const POLICY_ALLOW = 'allow';
    public const POLICY_DENY = 'deny';
    public const POLICY_REQUIRE_APPROVAL = 'require_approval';

    protected ?int $tenantId;
    protected array $policies;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->policies = $this->loadDefaultPolicies();
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    protected function loadDefaultPolicies(): array
    {
        return [
            'actions' => [
                'delete_order' => self::POLICY_DENY,
                'auto_refund' => self::POLICY_DENY,
                'modify_financial_data' => self::POLICY_DENY,
                'auto_purchase' => self::POLICY_REQUIRE_APPROVAL,
                'auto_transfer' => self::POLICY_ALLOW,
                'auto_restock' => self::POLICY_ALLOW,
                'finance_alert' => self::POLICY_ALLOW,
            ],
            'thresholds' => [
                'max_auto_purchase_amount' => 5000,
                'max_auto_transfer_amount' => 3000,
                'min_confidence_for_auto' => 90,
                'max_risk_for_auto' => DecisionRiskAnalyzer::RISK_LOW,
            ],
            'inventory' => [
                'high_risk_deny_transfer' => true,
                'out_of_stock_force_approval' => true,
            ],
            'suppliers' => [
                'high_risk_deny_auto_order' => true,
            ],
        ];
    }

    public function canExecute(DecisionContext $decision): array
    {
        $policyChecks = [];

        $policyChecks['action_policy'] = $this->checkActionPolicy($decision);
        $policyChecks['amount_policy'] = $this->checkAmountPolicy($decision);
        $policyChecks['confidence_policy'] = $this->checkConfidencePolicy($decision);
        $policyChecks['risk_policy'] = $this->checkRiskPolicy($decision);

        $allAllowed = true;
        $requiresApproval = false;

        foreach ($policyChecks as $check) {
            if ($check['result'] === self::POLICY_DENY) {
                $allAllowed = false;
            }
            if ($check['result'] === self::POLICY_REQUIRE_APPROVAL) {
                $requiresApproval = true;
            }
        }

        $finalDecision = $allAllowed
            ? ($requiresApproval ? self::POLICY_REQUIRE_APPROVAL : self::POLICY_ALLOW)
            : self::POLICY_DENY;

        return [
            'allowed' => $finalDecision === self::POLICY_ALLOW,
            'requires_approval' => $finalDecision === self::POLICY_REQUIRE_APPROVAL,
            'denied' => $finalDecision === self::POLICY_DENY,
            'final_decision' => $finalDecision,
            'checks' => $policyChecks,
            'evaluated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function checkActionPolicy(DecisionContext $decision): array
    {
        $decisionType = $decision->getDecisionType();
        $actionPolicies = $this->policies['actions'] ?? [];

        if (isset($actionPolicies[$decisionType])) {
            return [
                'policy' => 'action_policy',
                'result' => $actionPolicies[$decisionType],
                'reason' => "Action '{$decisionType}' policy: {$actionPolicies[$decisionType]}",
            ];
        }

        return [
            'policy' => 'action_policy',
            'result' => self::POLICY_ALLOW,
            'reason' => "No specific policy for action '{$decisionType}', default allow",
        ];
    }

    protected function checkAmountPolicy(DecisionContext $decision): array
    {
        $meta = $decision->getMeta();
        $amount = $meta['amount'] ?? $meta['total_cost'] ?? 0;
        $decisionType = $decision->getDecisionType();

        if ($decisionType === 'auto_purchase' && $amount > $this->policies['thresholds']['max_auto_purchase_amount']) {
            return [
                'policy' => 'amount_policy',
                'result' => self::POLICY_REQUIRE_APPROVAL,
                'reason' => "Amount €{$amount} exceeds threshold €{$this->policies['thresholds']['max_auto_purchase_amount']}",
            ];
        }

        if ($decisionType === 'auto_transfer' && $amount > $this->policies['thresholds']['max_auto_transfer_amount']) {
            return [
                'policy' => 'amount_policy',
                'result' => self::POLICY_REQUIRE_APPROVAL,
                'reason' => "Amount €{$amount} exceeds threshold €{$this->policies['thresholds']['max_auto_transfer_amount']}",
            ];
        }

        return [
            'policy' => 'amount_policy',
            'result' => self::POLICY_ALLOW,
            'reason' => 'Amount within acceptable range',
        ];
    }

    protected function checkConfidencePolicy(DecisionContext $decision): array
    {
        $confidence = $decision->getConfidence();
        $minConfidence = $this->policies['thresholds']['min_confidence_for_auto'];

        if ($confidence < $minConfidence) {
            return [
                'policy' => 'confidence_policy',
                'result' => self::POLICY_REQUIRE_APPROVAL,
                'reason' => "Confidence {$confidence}% below minimum {$minConfidence}%",
            ];
        }

        return [
            'policy' => 'confidence_policy',
            'result' => self::POLICY_ALLOW,
            'reason' => "Confidence {$confidence}% meets requirement",
        ];
    }

    protected function checkRiskPolicy(DecisionContext $decision): array
    {
        $riskLevel = $decision->getRiskLevel();
        $maxRisk = $this->policies['thresholds']['max_risk_for_auto'];

        $riskWeight = DecisionRiskAnalyzer::getWeight($riskLevel);
        $maxRiskWeight = DecisionRiskAnalyzer::getWeight($maxRisk);

        if ($riskWeight > $maxRiskWeight) {
            return [
                'policy' => 'risk_policy',
                'result' => self::POLICY_REQUIRE_APPROVAL,
                'reason' => "Risk level '{$riskLevel}' exceeds maximum allowed '{$maxRisk}'",
            ];
        }

        return [
            'policy' => 'risk_policy',
            'result' => self::POLICY_ALLOW,
            'reason' => "Risk level '{$riskLevel}' within acceptable range",
        ];
    }

    public function getPolicy(string $policyKey): mixed
    {
        $keys = explode('.', $policyKey);
        $value = $this->policies;

        foreach ($keys as $key) {
            if (!isset($value[$key])) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    public function setPolicy(string $policyKey, mixed $value): self
    {
        $keys = explode('.', $policyKey);
        $array = &$this->policies;

        foreach ($keys as $i => $key) {
            if ($i === count($keys) - 1) {
                $array[$key] = $value;
            } else {
                if (!isset($array[$key])) {
                    $array[$key] = [];
                }
                $array = &$array[$key];
            }
        }

        return $this;
    }

    public function getAllPolicies(): array
    {
        return $this->policies;
    }

    public function toText(): string
    {
        $text = "【AI 政策引擎】\n\n";

        $text .= "📋 行动政策：\n";
        foreach ($this->policies['actions'] as $action => $policy) {
            $policyLabel = match ($policy) {
                self::POLICY_ALLOW => '✅ 允许',
                self::POLICY_DENY => '❌ 禁止',
                self::POLICY_REQUIRE_APPROVAL => '⚠ 需审批',
                default => $policy,
            };
            $text .= "  • {$action}: {$policyLabel}\n";
        }

        $text .= "\n🎚️ 阈值设置：\n";
        $text .= "  • 最大自动采购金额：€{$this->policies['thresholds']['max_auto_purchase_amount']}\n";
        $text .= "  • 最大自动调仓金额：€{$this->policies['thresholds']['max_auto_transfer_amount']}\n";
        $text .= "  • 最小自动执行置信度：{$this->policies['thresholds']['min_confidence_for_auto']}%\n";
        $text .= "  • 最大自动执行风险：{$this->policies['thresholds']['max_risk_for_auto']}\n";

        return $text;
    }
}
