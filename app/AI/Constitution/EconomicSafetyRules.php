<?php

namespace App\AI\Constitution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EconomicSafetyRules
{
    protected string $rulesId;
    protected array $safetyRules;
    protected array $violations;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RULE_TYPE_BUDGET = 'budget';
    public const RULE_TYPE_SPENDING = 'spending';
    public const RULE_TYPE_PRICING = 'pricing';
    public const RULE_TYPE_INVENTORY = 'inventory';
    public const RULE_TYPE_CREDIT = 'credit';
    public const RULE_TYPE_RISK = 'risk';
    public const RULE_TYPE_LIQUIDITY = 'liquidity';

    public function __construct()
    {
        $this->rulesId = uniqid('economic_rules_', true);
        $this->safetyRules = $this->initializeRules();
        $this->violations = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeRules(): array
    {
        return [
            self::RULE_TYPE_BUDGET => [
                'name' => 'Budget Controls',
                'description' => 'Rules for budget management and spending limits',
                'enforceable' => true,
                'rules' => [
                    'max_daily_spend' => 10000,
                    'max_weekly_spend' => 50000,
                    'max_monthly_spend' => 200000,
                    'budget_utilization_alert_threshold' => 0.8,
                    'hard_stop_threshold' => 0.95,
                ],
            ],
            self::RULE_TYPE_SPENDING => [
                'name' => 'Spending Controls',
                'description' => 'Rules for individual spending transactions',
                'enforceable' => true,
                'rules' => [
                    'max_single_transaction' => 50000,
                    'require_approval_above' => 10000,
                    'max_approved_spend_per_hour' => 50000,
                    'spend_velocity_limit' => 100000,
                ],
            ],
            self::RULE_TYPE_PRICING => [
                'name' => 'Pricing Controls',
                'description' => 'Rules for price changes and adjustments',
                'enforceable' => true,
                'rules' => [
                    'max_price_increase_percent' => 20,
                    'max_price_decrease_percent' => 30,
                    'require_approval_for_increase_above' => 10,
                    'min_price_floor' => 0.01,
                    'price_change_cooldown_hours' => 24,
                ],
            ],
            self::RULE_TYPE_INVENTORY => [
                'name' => 'Inventory Controls',
                'description' => 'Rules for inventory management and ordering',
                'enforceable' => true,
                'rules' => [
                    'max_single_order_value' => 100000,
                    'max_inventory_holding_days' => 90,
                    'min_safety_stock_level' => 0.1,
                    'max_overstock_ratio' => 2.0,
                    'automatic_reorder_threshold' => 0.2,
                ],
            ],
            self::RULE_TYPE_CREDIT => [
                'name' => 'Credit Controls',
                'description' => 'Rules for credit extension and terms',
                'enforceable' => true,
                'rules' => [
                    'max_credit_limit_per_customer' => 50000,
                    'max_payment_terms_days' => 30,
                    'min_credit_score_requirement' => 600,
                    'max_outstanding_receivables' => 500000,
                    'late_payment_grace_period_days' => 7,
                ],
            ],
            self::RULE_TYPE_RISK => [
                'name' => 'Risk Controls',
                'description' => 'Rules for risk management and mitigation',
                'enforceable' => true,
                'rules' => [
                    'max_concentration_per_customer' => 0.2,
                    'max_concentration_per_product' => 0.3,
                    'max_exposure_per_market' => 0.4,
                    'value_at_risk_limit' => 50000,
                    'stop_loss_trigger' => 0.1,
                ],
            ],
            self::RULE_TYPE_LIQUIDITY => [
                'name' => 'Liquidity Controls',
                'description' => 'Rules for cash and liquidity management',
                'enforceable' => true,
                'rules' => [
                    'min_cash_reserve' => 100000,
                    'min_working_capital_ratio' => 1.2,
                    'max_debt_to_equity_ratio' => 2.0,
                    'min_current_ratio' => 1.5,
                    'emergency_cash_floor' => 50000,
                ],
            ],
        ];
    }

    public function validateEconomicAction(array $action): array
    {
        $validationId = uniqid('economic_validation_', true);

        Log::info('[EconomicSafetyRules] Validating economic action', [
            'validation_id' => $validationId,
        ]);

        $validation = [
            'validation_id' => $validationId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action' => $action,
            'rule_validations' => [],
            'overall_safe' => true,
            'violations' => [],
            'warnings' => [],
            'required_approvals' => [],
        ];

        $actionType = $action['type'] ?? 'unknown';

        foreach ($this->safetyRules as $ruleType => $ruleConfig) {
            if ($this->isRuleApplicable($actionType, $ruleType)) {
                $ruleValidation = $this->validateAgainstRule($action, $ruleType, $ruleConfig);
                $validation['rule_validations'][$ruleType] = $ruleValidation;

                if (!$ruleValidation['compliant']) {
                    $validation['overall_safe'] = false;
                    $validation['violations'][] = [
                        'rule_type' => $ruleType,
                        'violation' => $ruleValidation['violation'],
                        'severity' => $ruleValidation['severity'],
                    ];
                }

                if ($ruleValidation['warning']) {
                    $validation['warnings'][] = [
                        'rule_type' => $ruleType,
                        'warning' => $ruleValidation['warning'],
                    ];
                }

                if ($ruleValidation['requires_approval']) {
                    $validation['required_approvals'][] = $ruleValidation['approval_type'];
                }
            }
        }

        if (!$validation['overall_safe']) {
            $this->recordViolation($validation);
        }

        Log::info('[EconomicSafetyRules] Economic validation complete', [
            'validation_id' => $validationId,
            'overall_safe' => $validation['overall_safe'],
            'violations_count' => count($validation['violations']),
        ]);

        return $validation;
    }

    protected function isRuleApplicable(string $actionType, string $ruleType): bool
    {
        $applicability = [
            self::RULE_TYPE_BUDGET => ['spend', 'purchase', 'order', 'advertising', 'marketing'],
            self::RULE_TYPE_SPENDING => ['spend', 'purchase', 'payment', 'transfer'],
            self::RULE_TYPE_PRICING => ['price', 'pricing', 'discount', 'increase', 'decrease'],
            self::RULE_TYPE_INVENTORY => ['inventory', 'stock', 'order', 'reorder'],
            self::RULE_TYPE_CREDIT => ['credit', 'loan', 'terms', 'payment'],
            self::RULE_TYPE_RISK => ['investment', 'trade', 'exposure', 'position'],
            self::RULE_TYPE_LIQUIDITY => ['cash', 'liquidity', 'reserve', 'capital'],
        ];

        if (!isset($applicability[$ruleType])) {
            return true;
        }

        foreach ($applicability[$ruleType] as $keyword) {
            if (stripos($actionType, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    protected function validateAgainstRule(array $action, string $ruleType, array $ruleConfig): array
    {
        $compliant = true;
        $violation = '';
        $severity = 'low';
        $warning = '';
        $requiresApproval = false;
        $approvalType = '';

        $rules = $ruleConfig['rules'] ?? [];
        $amount = $action['amount'] ?? 0;
        $percent = $action['percent_change'] ?? 0;

        switch ($ruleType) {
            case self::RULE_TYPE_BUDGET:
                if ($amount > $rules['max_daily_spend']) {
                    $compliant = false;
                    $violation = "Amount {$amount} exceeds max daily spend {$rules['max_daily_spend']}";
                    $severity = 'high';
                }
                break;

            case self::RULE_TYPE_SPENDING:
                if ($amount > $rules['max_single_transaction']) {
                    $compliant = false;
                    $violation = "Transaction amount {$amount} exceeds max single transaction {$rules['max_single_transaction']}";
                    $severity = 'critical';
                }
                if ($amount > $rules['require_approval_above']) {
                    $requiresApproval = true;
                    $approvalType = 'finance_manager';
                }
                break;

            case self::RULE_TYPE_PRICING:
                if ($percent > $rules['max_price_increase_percent']) {
                    $compliant = false;
                    $violation = "Price increase {$percent}% exceeds max allowed {$rules['max_price_increase_percent']}%";
                    $severity = 'high';
                }
                if (abs($percent) > $rules['max_price_decrease_percent']) {
                    $compliant = false;
                    $violation = "Price decrease {$percent}% exceeds max allowed {$rules['max_price_decrease_percent']}%";
                    $severity = 'medium';
                }
                if ($percent > $rules['require_approval_for_increase_above']) {
                    $requiresApproval = true;
                    $approvalType = 'pricing_manager';
                }
                break;

            case self::RULE_TYPE_INVENTORY:
                if ($amount > $rules['max_single_order_value']) {
                    $compliant = false;
                    $violation = "Order value {$amount} exceeds max single order {$rules['max_single_order_value']}";
                    $severity = 'medium';
                }
                break;

            case self::RULE_TYPE_CREDIT:
                if ($amount > $rules['max_credit_limit_per_customer']) {
                    $compliant = false;
                    $violation = "Credit amount {$amount} exceeds max credit limit {$rules['max_credit_limit_per_customer']}";
                    $severity = 'high';
                }
                break;

            case self::RULE_TYPE_RISK:
                if ($amount > $rules['value_at_risk_limit']) {
                    $compliant = false;
                    $violation = "Risk exposure {$amount} exceeds VaR limit {$rules['value_at_risk_limit']}";
                    $severity = 'critical';
                }
                break;

            case self::RULE_TYPE_LIQUIDITY:
                if (isset($action['cash_reserve']) && $action['cash_reserve'] < $rules['min_cash_reserve']) {
                    $compliant = false;
                    $violation = "Cash reserve {$action['cash_reserve']} below minimum required {$rules['min_cash_reserve']}";
                    $severity = 'critical';
                }
                break;
        }

        return [
            'rule_type' => $ruleType,
            'rule_name' => $ruleConfig['name'],
            'compliant' => $compliant,
            'violation' => $violation,
            'severity' => $severity,
            'warning' => $warning,
            'requires_approval' => $requiresApproval,
            'approval_type' => $approvalType,
        ];
    }

    protected function recordViolation(array $validation): void
    {
        $this->violations[] = [
            'violation_id' => uniqid('economic_violation_', true),
            'validation' => $validation,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->violations) > 100) {
            array_shift($this->violations);
        }

        $this->updatedAt = Carbon::now();
    }

    public function getSafetyRules(): array
    {
        return $this->safetyRules;
    }

    public function getRecentViolations(int $limit = 10): array
    {
        return array_slice(array_reverse($this->violations), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'rules_id' => $this->rulesId,
            'rules_count' => count($this->safetyRules),
            'violations_count' => count($this->violations),
            'recent_violations' => $this->getRecentViolations(5),
            'rules' => $this->safetyRules,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
