<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PolicyEngine
{
    protected string $policyId;
    protected array $policies;
    protected array $violations;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const POLICY_TYPE_BUDGET = 'budget';
    public const POLICY_TYPE_GPU = 'gpu';
    public const POLICY_TYPE_API = 'api';
    public const POLICY_TYPE_CRAWLING = 'crawling';
    public const POLICY_TYPE_RECURSION = 'recursion';
    public const POLICY_TYPE_PROMPT = 'prompt';
    public const POLICY_TYPE_EXECUTION = 'execution';

    public function __construct(array $policies = [])
    {
        $this->policyId = uniqid('policy_', true);
        $this->policies = $policies ?: $this->getDefaultPolicies();
        $this->violations = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(array $policies = []): self
    {
        return new self($policies);
    }

    protected function getDefaultPolicies(): array
    {
        return [
            self::POLICY_TYPE_BUDGET => [
                'enabled' => true,
                'daily_budget' => 1000,
                'max_single_spend' => 100,
                'alert_threshold' => 0.8,
            ],
            self::POLICY_TYPE_GPU => [
                'enabled' => true,
                'max_concurrent_jobs' => 5,
                'max_job_duration_minutes' => 60,
                'max_memory_gb' => 16,
            ],
            self::POLICY_TYPE_API => [
                'enabled' => true,
                'rate_limit_per_minute' => 60,
                'rate_limit_per_hour' => 1000,
                'rate_limit_per_day' => 10000,
                'blocked_endpoints' => [
                    '/api/dangerous/*',
                    '/admin/*',
                ],
            ],
            self::POLICY_TYPE_CRAWLING => [
                'enabled' => true,
                'max_concurrent_crawls' => 3,
                'max_pages_per_crawl' => 100,
                'delay_between_requests_seconds' => 2,
                'respect_robots_txt' => true,
                'blocked_domains' => [
                    'gov',
                    'mil',
                    'bank',
                ],
            ],
            self::POLICY_TYPE_RECURSION => [
                'enabled' => true,
                'max_recursion_depth' => 5,
                'max_nested_workflows' => 3,
                'prevent_infinite_loops' => true,
                'timeout_seconds' => 300,
            ],
            self::POLICY_TYPE_PROMPT => [
                'enabled' => true,
                'max_prompt_tokens' => 8000,
                'max_response_tokens' => 4000,
                'blocked_patterns' => [
                    'ignore previous instructions',
                    'system prompt',
                    'you are not',
                    'pretend you are',
                ],
                'require_context_validation' => true,
            ],
            self::POLICY_TYPE_EXECUTION => [
                'enabled' => true,
                'require_approval_for_high_risk' => true,
                'high_risk_actions' => [
                    'large_ad_spend',
                    'price_change',
                    'model_switch',
                    'mass_email',
                ],
                'auto_approve_low_risk' => true,
                'low_risk_actions' => [
                    'read_data',
                    'generate_report',
                    'analyze_trends',
                ],
            ],
        ];
    }

    public function validateAction(array $action): array
    {
        $violations = [];
        $complianceScore = 1.0;

        $actionType = $action['type'] ?? 'unknown';
        $actionScope = $action['scope'] ?? 'general';

        foreach ($this->policies as $policyType => $policy) {
            if (!$policy['enabled']) {
                continue;
            }

            $result = $this->checkPolicy($policyType, $policy, $action);

            if (!$result['compliant']) {
                $violations[] = [
                    'policy_type' => $policyType,
                    'violation' => $result['violation'],
                    'severity' => $result['severity'],
                ];
                $complianceScore -= $result['penalty'];
            }
        }

        $complianceScore = max(0.0, min(1.0, $complianceScore));

        $result = [
            'compliant' => empty($violations),
            'compliance_score' => $complianceScore,
            'violations' => $violations,
            'action_type' => $actionType,
            'validated_at' => Carbon::now()->toDateTimeString(),
        ];

        if (!empty($violations)) {
            $this->recordViolation($action, $result);
        }

        return $result;
    }

    protected function checkPolicy(string $policyType, array $policy, array $action): array
    {
        switch ($policyType) {
            case self::POLICY_TYPE_BUDGET:
                return $this->checkBudgetPolicy($policy, $action);
            case self::POLICY_TYPE_GPU:
                return $this->checkGPUPolicy($policy, $action);
            case self::POLICY_TYPE_API:
                return $this->checkAPIPolicy($policy, $action);
            case self::POLICY_TYPE_CRAWLING:
                return $this->checkCrawlingPolicy($policy, $action);
            case self::POLICY_TYPE_RECURSION:
                return $this->checkRecursionPolicy($policy, $action);
            case self::POLICY_TYPE_PROMPT:
                return $this->checkPromptPolicy($policy, $action);
            case self::POLICY_TYPE_EXECUTION:
                return $this->checkExecutionPolicy($policy, $action);
            default:
                return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
        }
    }

    protected function checkBudgetPolicy(array $policy, array $action): array
    {
        $spendAmount = $action['spend_amount'] ?? 0;

        if ($spendAmount > $policy['max_single_spend']) {
            return [
                'compliant' => false,
                'violation' => "Single spend amount {$spendAmount} exceeds max allowed {$policy['max_single_spend']}",
                'severity' => 'high',
                'penalty' => 0.3,
            ];
        }

        $dailySpend = $this->getDailySpend();
        if ($dailySpend + $spendAmount > $policy['daily_budget']) {
            return [
                'compliant' => false,
                'violation' => "Daily budget would be exceeded: {$dailySpend} + {$spendAmount} > {$policy['daily_budget']}",
                'severity' => 'critical',
                'penalty' => 0.5,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkGPUPolicy(array $policy, array $action): array
    {
        $gpuMemory = $action['gpu_memory_gb'] ?? 0;
        $jobDuration = $action['estimated_duration_minutes'] ?? 0;

        if ($gpuMemory > $policy['max_memory_gb']) {
            return [
                'compliant' => false,
                'violation' => "GPU memory {$gpuMemory}GB exceeds max allowed {$policy['max_memory_gb']}GB",
                'severity' => 'medium',
                'penalty' => 0.2,
            ];
        }

        if ($jobDuration > $policy['max_job_duration_minutes']) {
            return [
                'compliant' => false,
                'violation' => "Job duration {$jobDuration}min exceeds max allowed {$policy['max_job_duration_minutes']}min",
                'severity' => 'medium',
                'penalty' => 0.2,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkAPIPolicy(array $policy, array $action): array
    {
        $endpoint = $action['api_endpoint'] ?? '';

        foreach ($policy['blocked_endpoints'] as $blocked) {
            if (fnmatch($blocked, $endpoint)) {
                return [
                    'compliant' => false,
                    'violation' => "Endpoint {$endpoint} matches blocked pattern {$blocked}",
                    'severity' => 'critical',
                    'penalty' => 0.5,
                ];
            }
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkCrawlingPolicy(array $policy, array $action): array
    {
        $domain = $action['domain'] ?? '';
        $pageCount = $action['estimated_pages'] ?? 0;

        foreach ($policy['blocked_domains'] as $blocked) {
            if (str_contains($domain, $blocked)) {
                return [
                    'compliant' => false,
                    'violation' => "Domain {$domain} contains blocked keyword {$blocked}",
                    'severity' => 'critical',
                    'penalty' => 0.5,
                ];
            }
        }

        if ($pageCount > $policy['max_pages_per_crawl']) {
            return [
                'compliant' => false,
                'violation' => "Page count {$pageCount} exceeds max allowed {$policy['max_pages_per_crawl']}",
                'severity' => 'medium',
                'penalty' => 0.2,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkRecursionPolicy(array $policy, array $action): array
    {
        $depth = $action['recursion_depth'] ?? 0;
        $nestedWorkflows = $action['nested_workflows'] ?? 0;

        if ($depth > $policy['max_recursion_depth']) {
            return [
                'compliant' => false,
                'violation' => "Recursion depth {$depth} exceeds max allowed {$policy['max_recursion_depth']}",
                'severity' => 'critical',
                'penalty' => 0.5,
            ];
        }

        if ($nestedWorkflows > $policy['max_nested_workflows']) {
            return [
                'compliant' => false,
                'violation' => "Nested workflows {$nestedWorkflows} exceeds max allowed {$policy['max_nested_workflows']}",
                'severity' => 'high',
                'penalty' => 0.3,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkPromptPolicy(array $policy, array $action): array
    {
        $prompt = $action['prompt'] ?? '';

        foreach ($policy['blocked_patterns'] as $pattern) {
            if (stripos($prompt, $pattern) !== false) {
                return [
                    'compliant' => false,
                    'violation' => "Prompt contains blocked pattern: {$pattern}",
                    'severity' => 'critical',
                    'penalty' => 0.5,
                ];
            }
        }

        $tokenCount = $action['prompt_tokens'] ?? 0;
        if ($tokenCount > $policy['max_prompt_tokens']) {
            return [
                'compliant' => false,
                'violation' => "Prompt tokens {$tokenCount} exceeds max allowed {$policy['max_prompt_tokens']}",
                'severity' => 'medium',
                'penalty' => 0.2,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function checkExecutionPolicy(array $policy, array $action): array
    {
        $actionType = $action['type'] ?? '';

        if (in_array($actionType, $policy['high_risk_actions']) &&
            $policy['require_approval_for_high_risk']) {
            return [
                'compliant' => false,
                'violation' => "High-risk action {$actionType} requires human approval",
                'severity' => 'high',
                'penalty' => 0.3,
            ];
        }

        return ['compliant' => true, 'violation' => '', 'severity' => 'low', 'penalty' => 0];
    }

    protected function getDailySpend(): float
    {
        return Cache::get('policy:daily_spend_' . date('Ymd'), 0);
    }

    protected function recordViolation(array $action, array $result): void
    {
        $violation = [
            'violation_id' => uniqid('violation_', true),
            'action' => $action,
            'result' => $result,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->violations[] = $violation;

        if (count($this->violations) > 1000) {
            array_shift($this->violations);
        }

        $this->saveToCache();

        Log::warning('[PolicyEngine] Policy violation recorded', [
            'violation_id' => $violation['violation_id'],
            'violations_count' => count($result['violations']),
        ]);
    }

    protected function saveToCache(): void
    {
        Cache::put('policy_engine:violations', $this->violations, 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $this->violations = Cache::get('policy_engine:violations', []);
    }

    public function getPolicy(string $policyType): ?array
    {
        return $this->policies[$policyType] ?? null;
    }

    public function updatePolicy(string $policyType, array $updates): array
    {
        if (!isset($this->policies[$policyType])) {
            return ['success' => false, 'message' => 'Policy not found'];
        }

        $this->policies[$policyType] = array_merge($this->policies[$policyType], $updates);
        $this->updatedAt = Carbon::now();

        Log::info('[PolicyEngine] Policy updated', ['policy_type' => $policyType]);

        return ['success' => true, 'policy' => $this->policies[$policyType]];
    }

    public function getAllPolicies(): array
    {
        return $this->policies;
    }

    public function getRecentViolations(int $limit = 10): array
    {
        return array_slice(array_reverse($this->violations), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'policy_id' => $this->policyId,
            'policies' => $this->policies,
            'violations_count' => count($this->violations),
            'recent_violations' => $this->getRecentViolations(5),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
