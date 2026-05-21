<?php

namespace App\AI\MetaCognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class FailureAnalysisEngine
{
    protected string $analysisId;
    protected array $failures;
    protected array $failureCategories;
    protected array $rootCauseAnalyses;
    protected array $correctiveActions;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const FAILURE_CATEGORY_SYNTAX = 'syntax_error';
    public const FAILURE_CATEGORY_RUNTIME = 'runtime_error';
    public const FAILURE_CATEGORY_LOGIC = 'logic_error';
    public const FAILURE_CATEGORY_PERFORMANCE = 'performance_error';
    public const FAILURE_CATEGORY_BUSINESS = 'business_error';
    public const FAILURE_CATEGORY_DATA = 'data_error';
    public const FAILURE_CATEGORY_NETWORK = 'network_error';
    public const FAILURE_CATEGORY_RESOURCE = 'resource_error';

    public const ROOT_CAUSE_HUMAN_ERROR = 'human_error';
    public const ROOT_CAUSE_AI_MISTAKE = 'ai_mistake';
    public const ROOT_CAUSE_SYSTEM_ERROR = 'system_error';
    public const ROOT_CAUSE_DATA_QUALITY = 'data_quality';
    public const ROOT_CAUSE_EXTERNAL_SERVICE = 'external_service';
    public const ROOT_CAUSE_UNKNOWN = 'unknown';

    public function __construct()
    {
        $this->analysisId = uniqid('failure_analysis_', true);
        $this->failures = [];
        $this->failureCategories = $this->initializeCategories();
        $this->rootCauseAnalyses = [];
        $this->correctiveActions = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeCategories(): array
    {
        return [
            self::FAILURE_CATEGORY_SYNTAX => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_RUNTIME => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_LOGIC => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_PERFORMANCE => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_BUSINESS => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_DATA => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_NETWORK => ['count' => 0, 'examples' => []],
            self::FAILURE_CATEGORY_RESOURCE => ['count' => 0, 'examples' => []],
        ];
    }

    public function analyzeFailure(array $executionResult): array
    {
        $analysisId = uniqid('analysis_', true);

        Log::info('[FailureAnalysisEngine] Starting failure analysis', [
            'analysis_id' => $analysisId,
        ]);

        $analysis = [
            'analysis_id' => $analysisId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'execution_result' => $executionResult,
            'failure_category' => $this->categorizeFailure($executionResult),
            'root_cause' => $this->identifyRootCause($executionResult),
            'impact_assessment' => $this->assessImpact($executionResult),
            'recurrence_risk' => $this->assessRecurrenceRisk($executionResult),
            'corrective_actions' => $this->generateCorrectiveActions($executionResult),
            'preventive_measures' => $this->suggestPreventiveMeasures($executionResult),
            'similar_failures' => $this->findSimilarFailures($executionResult),
        ];

        $this->recordFailure($analysis);
        $this->updateCategoryStats($analysis);
        $this->recordCorrectiveActions($analysis);

        Log::info('[FailureAnalysisEngine] Failure analysis complete', [
            'analysis_id' => $analysisId,
            'category' => $analysis['failure_category'],
            'root_cause' => $analysis['root_cause']['type'],
        ]);

        return $analysis;
    }

    protected function categorizeFailure(array $executionResult): string
    {
        $error = strtolower($executionResult['error'] ?? '');
        $action = strtolower($executionResult['action'] ?? '');

        if (str_contains($error, 'syntax') || str_contains($error, 'parse error')) {
            return self::FAILURE_CATEGORY_SYNTAX;
        }

        if (str_contains($error, 'timeout') || str_contains($error, 'memory') || str_contains($error, 'cpu')) {
            return self::FAILURE_CATEGORY_RESOURCE;
        }

        if (str_contains($error, 'connection') || str_contains($error, 'network') || str_contains($error, 'timeout')) {
            return self::FAILURE_CATEGORY_NETWORK;
        }

        if (str_contains($error, 'undefined') || str_contains($error, 'null') || str_contains($error, 'not found')) {
            return self::FAILURE_CATEGORY_DATA;
        }

        if (str_contains($action, 'recommend') || str_contains($action, 'price') || str_contains($action, 'inventory')) {
            if (!str_contains($error, 'syntax') && !str_contains($error, 'connection')) {
                return self::FAILURE_CATEGORY_BUSINESS;
            }
        }

        if (str_contains($error, 'slow') || str_contains($error, 'performance')) {
            return self::FAILURE_CATEGORY_PERFORMANCE;
        }

        if (str_contains($error, 'exception') || str_contains($error, 'fatal')) {
            return self::FAILURE_CATEGORY_RUNTIME;
        }

        return self::FAILURE_CATEGORY_LOGIC;
    }

    protected function identifyRootCause(array $executionResult): array
    {
        $error = strtolower($executionResult['error'] ?? '');
        $context = $executionResult['context'] ?? [];

        $rootCause = [
            'type' => self::ROOT_CAUSE_UNKNOWN,
            'confidence' => 0.5,
            'description' => 'Root cause could not be determined',
            'contributing_factors' => [],
        ];

        if (isset($context['human_initiated']) && $context['human_initiated']) {
            $rootCause['type'] = self::ROOT_CAUSE_HUMAN_ERROR;
            $rootCause['confidence'] = 0.8;
            $rootCause['description'] = 'Failure originated from human action or input';
        } elseif (isset($context['ai_generated']) && $context['ai_generated']) {
            $rootCause['type'] = self::ROOT_CAUSE_AI_MISTAKE;
            $rootCause['confidence'] = 0.85;
            $rootCause['description'] = 'Failure originated from AI-generated code or decision';
        } elseif (str_contains($error, 'external') || str_contains($error, 'api') || str_contains($error, 'service')) {
            $rootCause['type'] = self::ROOT_CAUSE_EXTERNAL_SERVICE;
            $rootCause['confidence'] = 0.9;
            $rootCause['description'] = 'Failure caused by external service or API';
        } elseif (str_contains($error, 'data') || str_contains($error, 'invalid') || str_contains($error, 'corrupt')) {
            $rootCause['type'] = self::ROOT_CAUSE_DATA_QUALITY;
            $rootCause['confidence'] = 0.8;
            $rootCause['description'] = 'Failure caused by poor data quality';
        }

        if (str_contains($error, 'syntax')) {
            $rootCause['contributing_factors'][] = 'Syntax error in code';
        }
        if (str_contains($error, 'timeout')) {
            $rootCause['contributing_factors'][] = 'Operation exceeded time limit';
        }
        if (str_contains($error, 'memory')) {
            $rootCause['contributing_factors'][] = 'Memory limit exceeded';
        }
        if (str_contains($error, 'permission')) {
            $rootCause['contributing_factors'][] = 'Permission or access issue';
        }

        return $rootCause;
    }

    protected function assessImpact(array $executionResult): array
    {
        $error = $executionResult['error'] ?? '';
        $context = $executionResult['context'] ?? [];

        $impact = [
            'level' => 'low',
            'scope' => 'local',
            'recoverable' => true,
            'data_loss' => false,
            'user_impact' => false,
            'financial_impact' => false,
            'description' => 'Minimal impact',
        ];

        if (str_contains(strtolower($error), 'critical') || str_contains(strtolower($error), 'fatal')) {
            $impact['level'] = 'critical';
            $impact['description'] = 'Critical system failure';
        } elseif (str_contains(strtolower($error), 'error')) {
            $impact['level'] = 'high';
            $impact['description'] = 'Significant error occurred';
        }

        if (isset($context['user_affected']) && $context['user_affected']) {
            $impact['user_impact'] = true;
            $impact['scope'] = 'user';
        }

        if (isset($context['financial_impact']) && $context['financial_impact']) {
            $impact['financial_impact'] = true;
            $impact['scope'] = 'business';
        }

        if (isset($context['data_loss']) && $context['data_loss']) {
            $impact['data_loss'] = true;
            $impact['recoverable'] = false;
        }

        if (isset($context['recoverable'])) {
            $impact['recoverable'] = $context['recoverable'];
        }

        return $impact;
    }

    protected function assessRecurrenceRisk(array $executionResult): array
    {
        $similarFailures = $this->findSimilarFailures($executionResult);
        $failureCount = count($similarFailures);

        $risk = [
            'level' => 'low',
            'probability' => 0.1,
            'mitigation_priority' => 'low',
            'similar_failures_count' => $failureCount,
        ];

        if ($failureCount >= 5) {
            $risk['level'] = 'critical';
            $risk['probability'] = 0.9;
            $risk['mitigation_priority'] = 'urgent';
        } elseif ($failureCount >= 3) {
            $risk['level'] = 'high';
            $risk['probability'] = 0.7;
            $risk['mitigation_priority'] = 'high';
        } elseif ($failureCount >= 1) {
            $risk['level'] = 'medium';
            $risk['probability'] = 0.4;
            $risk['mitigation_priority'] = 'medium';
        }

        return $risk;
    }

    protected function generateCorrectiveActions(array $executionResult): array
    {
        $category = $this->categorizeFailure($executionResult);
        $actions = [];

        switch ($category) {
            case self::FAILURE_CATEGORY_SYNTAX:
                $actions[] = [
                    'action' => 'Fix syntax errors',
                    'priority' => 'critical',
                    'steps' => ['Run syntax check', 'Review error messages', 'Fix identified issues'],
                ];
                break;
            case self::FAILURE_CATEGORY_RUNTIME:
                $actions[] = [
                    'action' => 'Add error handling',
                    'priority' => 'high',
                    'steps' => ['Add try-catch blocks', 'Implement fallbacks', 'Add logging'],
                ];
                break;
            case self::FAILURE_CATEGORY_LOGIC:
                $actions[] = [
                    'action' => 'Review business logic',
                    'priority' => 'high',
                    'steps' => ['Write unit tests', 'Review requirements', 'Validate logic'],
                ];
                break;
            case self::FAILURE_CATEGORY_PERFORMANCE:
                $actions[] = [
                    'action' => 'Optimize performance',
                    'priority' => 'medium',
                    'steps' => ['Profile code', 'Optimize hot paths', 'Add caching'],
                ];
                break;
            case self::FAILURE_CATEGORY_DATA:
                $actions[] = [
                    'action' => 'Validate data',
                    'priority' => 'high',
                    'steps' => ['Add data validation', 'Cleanse input data', 'Add data quality checks'],
                ];
                break;
            case self::FAILURE_CATEGORY_NETWORK:
                $actions[] = [
                    'action' => 'Improve network resilience',
                    'priority' => 'medium',
                    'steps' => ['Add retries', 'Implement circuit breakers', 'Add timeouts'],
                ];
                break;
            case self::FAILURE_CATEGORY_RESOURCE:
                $actions[] = [
                    'action' => 'Optimize resource usage',
                    'priority' => 'high',
                    'steps' => ['Optimize memory usage', 'Optimize CPU usage', 'Add resource monitoring'],
                ];
                break;
        }

        return $actions;
    }

    protected function suggestPreventiveMeasures(array $executionResult): array
    {
        return [
            [
                'measure' => 'Add comprehensive error handling',
                'implementation' => 'Add try-catch blocks and graceful degradation',
                'priority' => 'high',
            ],
            [
                'measure' => 'Implement logging and monitoring',
                'implementation' => 'Add detailed logging and real-time monitoring',
                'priority' => 'high',
            ],
            [
                'measure' => 'Write unit tests',
                'implementation' => 'Add test coverage for critical paths',
                'priority' => 'medium',
            ],
            [
                'measure' => 'Add validation',
                'implementation' => 'Validate all inputs and outputs',
                'priority' => 'high',
            ],
        ];
    }

    protected function findSimilarFailures(array $executionResult): array
    {
        $errorSignature = $this->generateErrorSignature($executionResult);
        $similar = [];

        foreach ($this->failures as $failure) {
            $failureSignature = $this->generateErrorSignature($failure['execution_result'] ?? []);
            if ($failureSignature === $errorSignature) {
                $similar[] = $failure;
            }
        }

        return $similar;
    }

    protected function generateErrorSignature(array $executionResult): string
    {
        $error = $executionResult['error'] ?? '';
        $action = $executionResult['action'] ?? '';
        return hash('sha256', $action . '|' . substr($error, 0, 100));
    }

    protected function recordFailure(array $analysis): void
    {
        $this->failures[] = $analysis;

        if (count($this->failures) > 1000) {
            array_shift($this->failures);
        }

        $this->saveToCache();
    }

    protected function updateCategoryStats(array $analysis): void
    {
        $category = $analysis['failure_category'];
        if (isset($this->failureCategories[$category])) {
            $this->failureCategories[$category]['count']++;
            $this->failureCategories[$category]['examples'][] = [
                'analysis_id' => $analysis['analysis_id'],
                'timestamp' => $analysis['timestamp'],
                'error' => substr($analysis['execution_result']['error'] ?? '', 0, 100),
            ];

            if (count($this->failureCategories[$category]['examples']) > 10) {
                array_shift($this->failureCategories[$category]['examples']);
            }
        }
    }

    protected function recordCorrectiveActions(array $analysis): void
    {
        foreach ($analysis['corrective_actions'] as $action) {
            $this->correctiveActions[] = [
                'action_id' => uniqid('corrective_', true),
                'analysis_id' => $analysis['analysis_id'],
                'action' => $action,
                'status' => 'pending',
                'created_at' => Carbon::now()->toDateTimeString(),
            ];
        }
    }

    public function getFailureStats(): array
    {
        $totalFailures = count($this->failures);
        $categoryStats = [];

        foreach ($this->failureCategories as $category => $data) {
            $categoryStats[$category] = [
                'count' => $data['count'],
                'percentage' => $totalFailures > 0 ? round(($data['count'] / $totalFailures) * 100, 2) : 0,
            ];
        }

        return [
            'total_failures' => $totalFailures,
            'categories' => $categoryStats,
            'pending_corrective_actions' => count(array_filter($this->correctiveActions, fn($a) => $a['status'] === 'pending')),
        ];
    }

    public function getRecentFailures(int $limit = 10): array
    {
        return array_slice(array_reverse($this->failures), 0, $limit);
    }

    protected function saveToCache(): void
    {
        Cache::put('failure_analysis:data', [
            'failures' => $this->failures,
            'failure_categories' => $this->failureCategories,
            'corrective_actions' => $this->correctiveActions,
        ], 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $data = Cache::get('failure_analysis:data', []);
        $this->failures = $data['failures'] ?? [];
        $this->failureCategories = $data['failure_categories'] ?? $this->failureCategories;
        $this->correctiveActions = $data['corrective_actions'] ?? [];
    }

    public function toArray(): array
    {
        return [
            'analysis_id' => $this->analysisId,
            'stats' => $this->getFailureStats(),
            'recent_failures' => $this->getRecentFailures(5),
            'categories' => $this->failureCategories,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
