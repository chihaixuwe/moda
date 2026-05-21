<?php

namespace App\AI\Execution;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ExecutionSafetyGuard
{
    protected array $safetyRules = [
        'max_daily_budget' => 1000,
        'max_price_adjustment' => 0.2,
        'min_ctr_threshold' => 0.01,
        'max_concurrent_tasks' => 10,
        'required_approval_threshold' => 0.7,
        'max_listings_per_hour' => 50,
    ];

    protected array $violations = [];
    protected array $approvals = [];

    public function __construct()
    {
        $this->loadRules();
    }

    public function validateDecisions(array $decisions): bool
    {
        $violations = [];

        foreach ($decisions as $decisionType => $decisionData) {
            $validation = $this->validateDecision($decisionType, $decisionData);
            if (!$validation['valid']) {
                $violations[] = $validation;
            }
        }

        if (!empty($violations)) {
            $this->recordViolations($violations);
            Log::warning('[ExecutionSafetyGuard] Decisions validation failed', ['violations' => $violations]);
            return false;
        }

        return true;
    }

    protected function validateDecision(string $decisionType, array $decisionData): array
    {
        $decision = $decisionData['decision'] ?? 'wait';
        $confidence = $decisionData['confidence'] ?? 0;

        switch ($decisionType) {
            case 'advertise':
                if ($decision === 'advertise') {
                    $budgetMultiplier = $decisionData['budget_multiplier'] ?? 1;
                    $dailyBudget = $this->getDailyBudgetUsed();
                    $maxBudget = $this->safetyRules['max_daily_budget'];

                    if ($dailyBudget + (100 * $budgetMultiplier) > $maxBudget) {
                        return [
                            'valid' => false,
                            'decision_type' => $decisionType,
                            'reason' => 'Budget limit exceeded',
                            'limit' => $maxBudget,
                            'current' => $dailyBudget,
                        ];
                    }
                }
                break;

            case 'adjust_price':
                if ($decision === 'adjust_price') {
                    $adjustment = abs($decisionData['adjustment_percent'] ?? 0) / 100;
                    $maxAdjustment = $this->safetyRules['max_price_adjustment'];

                    if ($adjustment > $maxAdjustment) {
                        return [
                            'valid' => false,
                            'decision_type' => $decisionType,
                            'reason' => 'Price adjustment too large',
                            'limit' => $maxAdjustment * 100 . '%',
                            'current' => $adjustment * 100 . '%',
                        ];
                    }
                }
                break;

            case 'list':
                if ($decision === 'list') {
                    $listingsThisHour = $this->getListingsThisHour();
                    $maxListings = $this->safetyRules['max_listings_per_hour'];

                    if ($listingsThisHour >= $maxListings) {
                        return [
                            'valid' => false,
                            'decision_type' => $decisionType,
                            'reason' => 'Listing limit per hour exceeded',
                            'limit' => $maxListings,
                            'current' => $listingsThisHour,
                        ];
                    }
                }
                break;
        }

        if ($confidence < $this->safetyRules['required_approval_threshold'] && $decision !== 'wait' && $decision !== 'maintain' && $decision !== 'hold') {
            return [
                'valid' => false,
                'decision_type' => $decisionType,
                'reason' => 'Confidence below approval threshold',
                'limit' => $this->safetyRules['required_approval_threshold'],
                'current' => $confidence,
                'requires_approval' => true,
            ];
        }

        return ['valid' => true, 'decision_type' => $decisionType];
    }

    public function validateTask(array $task): bool
    {
        $priority = $task['priority'] ?? 'medium';
        $type = $task['type'] ?? 'unknown';

        if ($priority === 'high' && $this->isEmergencyStopEnabled()) {
            Log::warning('[ExecutionSafetyGuard] High priority task blocked by emergency stop');
            return false;
        }

        return true;
    }

    public function validateAction(array $action): bool
    {
        $type = $action['type'] ?? 'unknown';
        $actionType = $action['action'] ?? 'unknown';

        if ($type === 'advertise' && $this->getDailyBudgetUsed() >= $this->safetyRules['max_daily_budget']) {
            Log::warning('[ExecutionSafetyGuard] Advertising action blocked - budget exhausted');
            return false;
        }

        return true;
    }

    public function requestApproval(string $decisionType, array $decisionData): string
    {
        $approvalId = uniqid('approval_', true);

        $this->approvals[$approvalId] = [
            'approval_id' => $approvalId,
            'decision_type' => $decisionType,
            'decision_data' => $decisionData,
            'status' => 'pending',
            'requested_at' => now()->toDateTimeString(),
        ];

        Cache::put('approval:pending:' . $approvalId, $this->approvals[$approvalId], 86400);

        Log::info('[ExecutionSafetyGuard] Approval requested', ['approval_id' => $approvalId]);

        return $approvalId;
    }

    public function approve(string $approvalId): bool
    {
        if (isset($this->approvals[$approvalId])) {
            $this->approvals[$approvalId]['status'] = 'approved';
            $this->approvals[$approvalId]['approved_at'] = now()->toDateTimeString();
            Cache::forget('approval:pending:' . $approvalId);
            Log::info('[ExecutionSafetyGuard] Decision approved', ['approval_id' => $approvalId]);
            return true;
        }
        return false;
    }

    public function reject(string $approvalId): bool
    {
        if (isset($this->approvals[$approvalId])) {
            $this->approvals[$approvalId]['status'] = 'rejected';
            $this->approvals[$approvalId]['rejected_at'] = now()->toDateTimeString();
            Cache::forget('approval:pending:' . $approvalId);
            Log::info('[ExecutionSafetyGuard] Decision rejected', ['approval_id' => $approvalId]);
            return true;
        }
        return false;
    }

    public function emergencyStop(): void
    {
        Cache::put('safety:emergency_stop', true, 86400);
        Log::critical('[ExecutionSafetyGuard] EMERGENCY STOP ACTIVATED');
    }

    public function resumeFromEmergency(): void
    {
        Cache::forget('safety:emergency_stop');
        Log::info('[ExecutionSafetyGuard] Emergency stop cleared');
    }

    public function isEmergencyStopEnabled(): bool
    {
        return Cache::get('safety:emergency_stop', false);
    }

    protected function getDailyBudgetUsed(): float
    {
        return Cache::get('safety:daily_budget_used', 0);
    }

    public function recordBudgetUsage(float $amount): void
    {
        $current = $this->getDailyBudgetUsed();
        Cache::put('safety:daily_budget_used', $current + $amount, 86400);
    }

    protected function getListingsThisHour(): int
    {
        return Cache::get('safety:listings_this_hour', 0);
    }

    public function recordListing(): void
    {
        $current = $this->getListingsThisHour();
        Cache::put('safety:listings_this_hour', $current + 1, 3600);
    }

    protected function recordViolations(array $violations): void
    {
        foreach ($violations as $violation) {
            $this->violations[] = array_merge($violation, [
                'timestamp' => now()->toDateTimeString(),
            ]);
        }

        if (count($this->violations) > 100) {
            array_splice($this->violations, 0, count($this->violations) - 100);
        }
    }

    public function updateRule(string $ruleName, $value): void
    {
        if (isset($this->safetyRules[$ruleName])) {
            $this->safetyRules[$ruleName] = $value;
            $this->saveRules();
            Log::info('[ExecutionSafetyGuard] Safety rule updated', ['rule' => $ruleName, 'value' => $value]);
        }
    }

    protected function loadRules(): void
    {
        $savedRules = Cache::get('safety:rules', []);
        $this->safetyRules = array_merge($this->safetyRules, $savedRules);
    }

    protected function saveRules(): void
    {
        Cache::put('safety:rules', $this->safetyRules, 86400 * 30);
    }

    public function getSafetyRules(): array
    {
        return $this->safetyRules;
    }

    public function getPendingApprovals(): array
    {
        return array_filter($this->approvals, fn($a) => $a['status'] === 'pending');
    }

    public function getRecentViolations(int $limit = 20): array
    {
        return array_slice($this->violations, -$limit);
    }

    public function getDashboardData(): array
    {
        return [
            'emergency_stop' => $this->isEmergencyStopEnabled(),
            'safety_rules' => $this->safetyRules,
            'pending_approvals_count' => count($this->getPendingApprovals()),
            'violations_count' => count($this->violations),
            'daily_budget_used' => $this->getDailyBudgetUsed(),
            'listings_this_hour' => $this->getListingsThisHour(),
        ];
    }
}
