<?php

namespace App\AI\Actions;

use App\AI\Governance\AIPolicyEngine;
use App\AI\Governance\AIRiskControl;

class ActionValidator
{
    protected ?AIPolicyEngine $policyEngine;
    protected ?AIRiskControl $riskControl;
    protected array $customValidators;
    protected array $validationRules;

    public function __construct(
        ?AIPolicyEngine $policyEngine = null,
        ?AIRiskControl $riskControl = null
    ) {
        $this->policyEngine = $policyEngine;
        $this->riskControl = $riskControl;
        $this->customValidators = [];
        $this->validationRules = $this->getDefaultRules();
    }

    public static function make(
        ?AIPolicyEngine $policyEngine = null,
        ?AIRiskControl $riskControl = null
    ): self {
        return new self($policyEngine, $riskControl);
    }

    public function setPolicyEngine(AIPolicyEngine $policyEngine): self
    {
        $this->policyEngine = $policyEngine;
        return $this;
    }

    public function setRiskControl(AIRiskControl $riskControl): self
    {
        $this->riskControl = $riskControl;
        return $this;
    }

    public function addValidator(callable $validator): self
    {
        $this->customValidators[] = $validator;
        return $this;
    }

    public function addValidationRule(string $rule, callable $check): self
    {
        $this->validationRules[$rule] = $check;
        return $this;
    }

    public function validate(ActionIntent $intent): array
    {
        $errors = [];

        $intent->markAsValidating();

        $errors = array_merge($errors, $this->validateBasic($intent));
        $errors = array_merge($errors, $this->validatePayload($intent));
        $errors = array_merge($errors, $this->validateBudget($intent));
        $errors = array_merge($errors, $this->validatePolicy($intent));
        $errors = array_merge($errors, $this->validateRisk($intent));
        $errors = array_merge($errors, $this->validateDuplicate($intent));
        $errors = array_merge($errors, $this->validateCustom($intent));

        if (empty($errors)) {
            $intent->markAsValid();
        } else {
            $intent->markAsInvalid($errors);
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'intent' => $intent,
        ];
    }

    public function validatePlan(ActionPlan $plan): array
    {
        $allErrors = [];
        $stepResults = [];

        foreach ($plan->getSteps() as $index => $step) {
            $result = $this->validate($step);
            $stepResults[$index] = $result;
            if (!$result['valid']) {
                $allErrors = array_merge($allErrors, $result['errors']);
            }
        }

        return [
            'valid' => empty($allErrors),
            'errors' => $allErrors,
            'step_results' => $stepResults,
            'plan' => $plan,
        ];
    }

    protected function validateBasic(ActionIntent $intent): array
    {
        $errors = [];

        if (empty($intent->getType())) {
            $errors[] = 'Action type is required';
        }

        if (empty($intent->getTarget())) {
            $errors[] = 'Action target is required';
        }

        return $errors;
    }

    protected function validatePayload(ActionIntent $intent): array
    {
        $errors = [];

        $type = $intent->getType();

        if (str_starts_with($type, 'purchase.')) {
            if (!$intent->has('product_id') && !$intent->has('product_name')) {
                $errors[] = 'Product ID or name is required for purchase actions';
            }
            if (!$intent->has('quantity')) {
                $errors[] = 'Quantity is required for purchase actions';
            }
            if ($intent->get('quantity', 0) <= 0) {
                $errors[] = 'Quantity must be greater than 0';
            }
        }

        return $errors;
    }

    protected function validateBudget(ActionIntent $intent): array
    {
        $errors = [];

        $estimatedCost = $intent->get('estimated_cost');
        $budgetLimit = $intent->get('budget_limit');

        if ($estimatedCost !== null && $budgetLimit !== null) {
            if ($estimatedCost > $budgetLimit) {
                $errors[] = "Estimated cost ({$estimatedCost}) exceeds budget limit ({$budgetLimit})";
            }
        }

        return $errors;
    }

    protected function validatePolicy(ActionIntent $intent): array
    {
        $errors = [];

        if (!$this->policyEngine) {
            return $errors;
        }

        try {
            $policyCheck = $this->policyEngine->checkPolicy(
                $intent->getType(),
                $intent->getPayload()
            );

            if (!$policyCheck['allowed'] ?? true) {
                $errors[] = $policyCheck['reason'] ?? 'Action blocked by policy';
            }
        } catch (\Exception $e) {
            // Ignore policy check errors
        }

        return $errors;
    }

    protected function validateRisk(ActionIntent $intent): array
    {
        $errors = [];

        if (!$this->riskControl) {
            return $errors;
        }

        try {
            $riskCheck = $this->riskControl->assessRisk(
                $intent->getType(),
                $intent->getPayload()
            );

            $riskLevel = $riskCheck['risk_level'] ?? 'low';

            if ($riskLevel === 'critical' && !$intent->isUrgent()) {
                $errors[] = 'Action has critical risk, requires CEO approval';
                $intent->setRequiresApproval(true);
            } elseif ($riskLevel === 'high') {
                $errors[] = 'Action has high risk, please review';
            }
        } catch (\Exception $e) {
            // Ignore risk check errors
        }

        return $errors;
    }

    protected function validateDuplicate(ActionIntent $intent): array
    {
        $errors = [];

        $cooldown = $intent->getMetadata('cooldown_seconds', 0);
        if ($cooldown > 0) {
            $lastExecuted = $intent->getMetadata('last_executed_at');
            if ($lastExecuted) {
                $elapsed = Carbon::parse($lastExecuted)->diffInSeconds(Carbon::now());
                if ($elapsed < $cooldown) {
                    $errors[] = "Action cooldown active, please wait " . ($cooldown - $elapsed) . " seconds";
                }
            }
        }

        return $errors;
    }

    protected function validateCustom(ActionIntent $intent): array
    {
        $errors = [];

        foreach ($this->customValidators as $validator) {
            $result = $validator($intent);
            if (is_array($result) && !empty($result)) {
                $errors = array_merge($errors, $result);
            } elseif (is_string($result)) {
                $errors[] = $result;
            }
        }

        return $errors;
    }

    protected function getDefaultRules(): array
    {
        return [
            'required_fields' => fn($intent) => $this->validateBasic($intent),
            'payload_validation' => fn($intent) => $this->validatePayload($intent),
            'budget_check' => fn($intent) => $this->validateBudget($intent),
            'policy_check' => fn($intent) => $this->validatePolicy($intent),
            'risk_check' => fn($intent) => $this->validateRisk($intent),
            'duplicate_check' => fn($intent) => $this->validateDuplicate($intent),
        ];
    }

    public function dryRun(ActionIntent $intent): array
    {
        $intent->setDryRun(true);
        return $this->validate($intent);
    }

    public function toArray(): array
    {
        return [
            'has_policy_engine' => $this->policyEngine !== null,
            'has_risk_control' => $this->riskControl !== null,
            'custom_validator_count' => count($this->customValidators),
            'validation_rules' => array_keys($this->validationRules),
        ];
    }
}
