<?php

namespace App\AI\MetaCognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SelfReflectionEngine
{
    protected string $reflectionId;
    protected array $reflections;
    protected array $successPatterns;
    protected array $failurePatterns;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct()
    {
        $this->reflectionId = uniqid('self_reflection_', true);
        $this->reflections = [];
        $this->successPatterns = [];
        $this->failurePatterns = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(): self
    {
        return new self();
    }

    public function reflectOnExecution(array $executionResult): array
    {
        $reflectionId = uniqid('reflection_', true);

        Log::info('[SelfReflectionEngine] Starting self-reflection', [
            'reflection_id' => $reflectionId,
        ]);

        $reflection = [
            'reflection_id' => $reflectionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'execution_result' => $executionResult,
            'what_happened' => $this->analyzeWhatHappened($executionResult),
            'why_success' => $executionResult['success'] ? $this->analyzeWhySuccess($executionResult) : null,
            'why_failure' => !$executionResult['success'] ? $this->analyzeWhyFailure($executionResult) : null,
            'inefficiencies' => $this->findInefficiencies($executionResult),
            'high_risk_areas' => $this->identifyHighRiskAreas($executionResult),
            'lessons_learned' => $this->extractLessons($executionResult),
            'improvement_suggestions' => $this->generateImprovements($executionResult),
            'success' => $executionResult['success'] ?? false,
        ];

        $this->recordReflection($reflection);
        $this->extractPatterns($reflection);

        Log::info('[SelfReflectionEngine] Self-reflection complete', [
            'reflection_id' => $reflectionId,
            'success' => $reflection['success'],
        ]);

        return $reflection;
    }

    protected function analyzeWhatHappened(array $executionResult): array
    {
        return [
            'action_taken' => $executionResult['action'] ?? 'unknown',
            'outcome' => $executionResult['success'] ? 'success' : 'failure',
            'duration_ms' => $executionResult['duration_ms'] ?? 0,
            'resources_used' => $executionResult['resources_used'] ?? [],
            'output_produced' => isset($executionResult['output']),
            'errors_occurred' => isset($executionResult['error']),
        ];
    }

    protected function analyzeWhySuccess(array $executionResult): array
    {
        $factors = [];

        if (isset($executionResult['method'])) {
            $factors[] = 'Used correct method: ' . $executionResult['method'];
        }

        if (isset($executionResult['parameters'])) {
            $factors[] = 'Parameters were properly configured';
        }

        if (isset($executionResult['error_handling']) && $executionResult['error_handling']) {
            $factors[] = 'Error handling was effective';
        }

        $factors[] = 'Execution followed expected workflow';

        return [
            'success_factors' => $factors,
            'contribution_score' => min(1.0, count($factors) * 0.25),
        ];
    }

    protected function analyzeWhyFailure(array $executionResult): array
    {
        $causes = [];

        if (isset($executionResult['error'])) {
            $causes[] = 'Error occurred: ' . substr($executionResult['error'], 0, 200);
        }

        if (isset($executionResult['validation']) && !$executionResult['validation']) {
            $causes[] = 'Validation failed';
        }

        if (isset($executionResult['timeout']) && $executionResult['timeout']) {
            $causes[] = 'Execution timed out';
        }

        if (empty($causes)) {
            $causes[] = 'Unknown failure cause - requires deeper analysis';
        }

        return [
            'root_causes' => $causes,
            'failure_severity' => $this->assessFailureSeverity($executionResult),
            'preventable' => $this->wasPreventable($executionResult),
        ];
    }

    protected function assessFailureSeverity(array $executionResult): string
    {
        $impact = $executionResult['impact'] ?? 'medium';

        if ($impact === 'critical' || isset($executionResult['data_loss'])) {
            return 'critical';
        } elseif ($impact === 'high' || isset($executionResult['user_affected'])) {
            return 'high';
        } elseif ($impact === 'medium') {
            return 'medium';
        }

        return 'low';
    }

    protected function wasPreventable(array $executionResult): bool
    {
        if (isset($executionResult['validation']) && !$executionResult['validation']) {
            return true;
        }

        if (isset($executionResult['timeout'])) {
            return true;
        }

        if (isset($executionResult['error']) && str_contains(strtolower($executionResult['error']), 'syntax')) {
            return true;
        }

        return false;
    }

    protected function findInefficiencies(array $executionResult): array
    {
        $inefficiencies = [];
        $duration = $executionResult['duration_ms'] ?? 0;

        if ($duration > 5000) {
            $inefficiencies[] = [
                'type' => 'slow_execution',
                'description' => "Execution took {$duration}ms - consider optimization",
                'severity' => $duration > 10000 ? 'high' : 'medium',
            ];
        }

        $memory = $executionResult['memory_used_mb'] ?? 0;
        if ($memory > 100) {
            $inefficiencies[] = [
                'type' => 'high_memory',
                'description' => "Memory usage {$memory}MB - check for leaks",
                'severity' => $memory > 500 ? 'high' : 'medium',
            ];
        }

        $tokens = $executionResult['tokens_used'] ?? 0;
        if ($tokens > 4000) {
            $inefficiencies[] = [
                'type' => 'excessive_tokens',
                'description' => "Token usage {$tokens} - consider prompt optimization",
                'severity' => $tokens > 8000 ? 'high' : 'medium',
            ];
        }

        return $inefficiencies;
    }

    protected function identifyHighRiskAreas(array $executionResult): array
    {
        $riskAreas = [];

        if (isset($executionResult['external_api']) && $executionResult['external_api']) {
            $riskAreas[] = [
                'area' => 'external_api',
                'risk_level' => 'medium',
                'mitigation' => 'Add retries and circuit breakers',
            ];
        }

        if (isset($executionResult['database_write']) && $executionResult['database_write']) {
            $riskAreas[] = [
                'area' => 'database_write',
                'risk_level' => 'high',
                'mitigation' => 'Use transactions and backups',
            ];
        }

        if (isset($executionResult['user_data']) && $executionResult['user_data']) {
            $riskAreas[] = [
                'area' => 'user_data',
                'risk_level' => 'critical',
                'mitigation' => 'Ensure compliance with data protection regulations',
            ];
        }

        return $riskAreas;
    }

    protected function extractLessons(array $executionResult): array
    {
        $lessons = [];
        $success = $executionResult['success'] ?? false;

        if ($success) {
            $lessons[] = [
                'lesson' => 'This execution pattern was successful',
                'type' => 'positive',
                'applicability' => 'high',
            ];
        } else {
            $lessons[] = [
                'lesson' => 'This execution pattern requires improvement',
                'type' => 'negative',
                'applicability' => 'high',
            ];
        }

        if (isset($executionResult['method'])) {
            $lessons[] = [
                'lesson' => "Method '{$executionResult['method']}' " . ($success ? 'worked well' : 'needs review'),
                'type' => $success ? 'positive' : 'negative',
                'applicability' => 'medium',
            ];
        }

        return $lessons;
    }

    protected function generateImprovements(array $executionResult): array
    {
        $improvements = [];
        $inefficiencies = $this->findInefficiencies($executionResult);

        foreach ($inefficiencies as $inefficiency) {
            $improvements[] = [
                'area' => $inefficiency['type'],
                'suggestion' => $this->getImprovementSuggestion($inefficiency),
                'priority' => $inefficiency['severity'],
                'estimated_effort' => $this->estimateEffort($inefficiency),
            ];
        }

        if (!$executionResult['success']) {
            $improvements[] = [
                'area' => 'error_handling',
                'suggestion' => 'Add comprehensive error handling and recovery',
                'priority' => 'high',
                'estimated_effort' => 'medium',
            ];
        }

        return $improvements;
    }

    protected function getImprovementSuggestion(array $inefficiency): string
    {
        return match ($inefficiency['type']) {
            'slow_execution' => 'Profile and optimize hot code paths, consider caching',
            'high_memory' => 'Review memory usage, unset variables, use generators',
            'excessive_tokens' => 'Optimize prompts, use shorter contexts, implement RAG',
            default => 'Review and optimize the implementation',
        };
    }

    protected function estimateEffort(array $inefficiency): string
    {
        return match ($inefficiency['severity']) {
            'high' => 'high',
            'medium' => 'medium',
            default => 'low',
        };
    }

    protected function recordReflection(array $reflection): void
    {
        $this->reflections[] = $reflection;

        if (count($this->reflections) > 1000) {
            array_shift($this->reflections);
        }

        $this->saveToCache();
    }

    protected function extractPatterns(array $reflection): void
    {
        if ($reflection['success']) {
            $patternKey = $this->generatePatternKey($reflection);
            if (!isset($this->successPatterns[$patternKey])) {
                $this->successPatterns[$patternKey] = [
                    'pattern_key' => $patternKey,
                    'occurrences' => 0,
                    'first_occurrence' => Carbon::now()->toDateTimeString(),
                    'last_occurrence' => Carbon::now()->toDateTimeString(),
                    'example_reflection' => $reflection,
                ];
            }
            $this->successPatterns[$patternKey]['occurrences']++;
            $this->successPatterns[$patternKey]['last_occurrence'] = Carbon::now()->toDateTimeString();
        } else {
            $patternKey = $this->generatePatternKey($reflection);
            if (!isset($this->failurePatterns[$patternKey])) {
                $this->failurePatterns[$patternKey] = [
                    'pattern_key' => $patternKey,
                    'occurrences' => 0,
                    'first_occurrence' => Carbon::now()->toDateTimeString(),
                    'last_occurrence' => Carbon::now()->toDateTimeString(),
                    'example_reflection' => $reflection,
                ];
            }
            $this->failurePatterns[$patternKey]['occurrences']++;
            $this->failurePatterns[$patternKey]['last_occurrence'] = Carbon::now()->toDateTimeString();
        }
    }

    protected function generatePatternKey(array $reflection): string
    {
        $action = $reflection['execution_result']['action'] ?? 'unknown';
        $method = $reflection['execution_result']['method'] ?? 'unknown';
        return hash('sha256', $action . '|' . $method);
    }

    public function getRecentReflections(int $limit = 10): array
    {
        return array_slice(array_reverse($this->reflections), 0, $limit);
    }

    public function getSuccessPatterns(): array
    {
        return array_values($this->successPatterns);
    }

    public function getFailurePatterns(): array
    {
        return array_values($this->failurePatterns);
    }

    protected function saveToCache(): void
    {
        Cache::put('self_reflection:data', [
            'reflections' => $this->reflections,
            'success_patterns' => $this->successPatterns,
            'failure_patterns' => $this->failurePatterns,
        ], 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $data = Cache::get('self_reflection:data', []);
        $this->reflections = $data['reflections'] ?? [];
        $this->successPatterns = $data['success_patterns'] ?? [];
        $this->failurePatterns = $data['failure_patterns'] ?? [];
    }

    public function toArray(): array
    {
        return [
            'reflection_id' => $this->reflectionId,
            'reflections_count' => count($this->reflections),
            'success_patterns_count' => count($this->successPatterns),
            'failure_patterns_count' => count($this->failurePatterns),
            'recent_reflections' => $this->getRecentReflections(5),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
