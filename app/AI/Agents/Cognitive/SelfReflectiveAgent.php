<?php

namespace App\AI\Agents\Cognitive;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SelfReflectiveAgent
{
    protected string $agentId;
    protected array $config;
    protected array $decisionHistory;
    protected array $failureAnalysis;
    protected array $improvementPlans;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->agentId = uniqid('self_reflective_', true);
        $this->config = array_merge([
            'reflection_frequency' => 1,
            'failure_threshold' => 0.3,
            'auto_improvement' => true,
        ], $config);
        $this->decisionHistory = [];
        $this->failureAnalysis = [];
        $this->improvementPlans = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function reflect(array $executionResult): array
    {
        Log::info("[SelfReflectiveAgent] Starting self-reflection", [
            'agent_id' => $this->agentId,
        ]);

        $reflection = [
            'reflection_id' => uniqid('reflection_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'execution_result' => $executionResult,
        ];

        $reflection['decision_quality'] = $this->evaluateDecisionQuality($executionResult);
        $reflection['efficiency_analysis'] = $this->analyzeEfficiency($executionResult);
        $reflection['failure_analysis'] = $this->analyzeFailure($executionResult);
        $reflection['reasoning_drift'] = $this->detectReasoningDrift($executionResult);
        $reflection['improvement_plan'] = $this->generateSelfImprovementPlan($reflection);

        $this->recordDecision($executionResult, $reflection);
        $this->updatedAt = Carbon::now();

        Log::info("[SelfReflectiveAgent] Self-reflection complete", [
            'decision_quality' => $reflection['decision_quality']['score'],
            'improvement_actions' => count($reflection['improvement_plan']['actions']),
        ]);

        return $reflection;
    }

    protected function evaluateDecisionQuality(array $executionResult): array
    {
        $success = $executionResult['success'] ?? false;
        $efficiency = $executionResult['efficiency'] ?? 0.5;
        $resourceUsage = $executionResult['resource_usage'] ?? 0.5;

        $qualityScore = 0;
        $qualityScore += $success ? 0.4 : 0.1;
        $qualityScore += $efficiency * 0.3;
        $qualityScore += (1 - $resourceUsage) * 0.3;

        return [
            'score' => max(0.0, min(1.0, $qualityScore)),
            'success' => $success,
            'efficiency' => $efficiency,
            'resource_usage' => $resourceUsage,
            'quality_level' => $qualityScore > 0.7 ? 'excellent' : 
                            ($qualityScore > 0.4 ? 'good' : 
                            ($qualityScore > 0.2 ? 'poor' : 'critical')),
        ];
    }

    protected function analyzeEfficiency(array $executionResult): array
    {
        $timeSpent = $executionResult['time_spent'] ?? 1.0;
        $tokensUsed = $executionResult['tokens_used'] ?? 1000;
        $expectedTime = $executionResult['expected_time'] ?? 1.0;
        $expectedTokens = $executionResult['expected_tokens'] ?? 1000;

        $timeEfficiency = $expectedTime > 0 ? max(0, 1 - ($timeSpent - $expectedTime) / $expectedTime) : 0.5;
        $tokenEfficiency = $expectedTokens > 0 ? max(0, 1 - ($tokensUsed - $expectedTokens) / $expectedTokens) : 0.5;

        $wastage = [];
        if ($timeSpent > $expectedTime * 1.5) {
            $wastage[] = 'excessive_time';
        }
        if ($tokensUsed > $expectedTokens * 1.5) {
            $wastage[] = 'excessive_tokens';
        }

        return [
            'time_efficiency' => $timeEfficiency,
            'token_efficiency' => $tokenEfficiency,
            'wastage' => $wastage,
            'overall_efficiency' => ($timeEfficiency + $tokenEfficiency) / 2,
        ];
    }

    protected function analyzeFailure(array $executionResult): array
    {
        $success = $executionResult['success'] ?? true;
        $error = $executionResult['error'] ?? null;
        $failures = [];

        if (!$success) {
            $failures[] = [
                'type' => 'execution_failure',
                'severity' => $error ? 'high' : 'medium',
                'error' => $error,
            ];
        }

        $efficiency = $executionResult['efficiency'] ?? 0.5;
        if ($efficiency < $this->config['failure_threshold']) {
            $failures[] = [
                'type' => 'efficiency_failure',
                'severity' => $efficiency < 0.1 ? 'critical' : 'medium',
                'efficiency' => $efficiency,
            ];
        }

        return [
            'has_failures' => !empty($failures),
            'failures' => $failures,
            'failure_count' => count($failures),
        ];
    }

    protected function detectReasoningDrift(array $executionResult): array
    {
        $drifts = [];
        $decisionPath = $executionResult['decision_path'] ?? [];
        $expectedPath = $executionResult['expected_path'] ?? [];

        if (!empty($expectedPath) && !empty($decisionPath)) {
            $pathSimilarity = $this->calculatePathSimilarity($decisionPath, $expectedPath);
            if ($pathSimilarity < 0.7) {
                $drifts[] = [
                    'type' => 'path_drift',
                    'similarity' => $pathSimilarity,
                    'expected_path' => $expectedPath,
                    'actual_path' => $decisionPath,
                ];
            }
        }

        $previousDecision = end($this->decisionHistory);
        if ($previousDecision) {
            $contextStability = $this->calculateContextStability($executionResult, $previousDecision);
            if ($contextStability < 0.6) {
                $drifts[] = [
                    'type' => 'context_drift',
                    'stability' => $contextStability,
                ];
            }
        }

        return [
            'has_drifts' => !empty($drifts),
            'drifts' => $drifts,
            'drift_count' => count($drifts),
        ];
    }

    protected function calculatePathSimilarity(array $path1, array $path2): float
    {
        if (empty($path1) || empty($path2)) {
            return 0.5;
        }

        $intersection = array_intersect($path1, $path2);
        $union = array_unique(array_merge($path1, $path2));

        return count($union) > 0 ? count($intersection) / count($union) : 0.5;
    }

    protected function calculateContextStability(array $current, array $previous): float
    {
        return 0.7 + (mt_rand(-20, 20) / 100);
    }

    protected function generateSelfImprovementPlan(array $reflection): array
    {
        $actions = [];

        $quality = $reflection['decision_quality'];
        if ($quality['quality_level'] === 'poor' || $quality['quality_level'] === 'critical') {
            $actions[] = [
                'action' => 'increase_reasoning_depth',
                'priority' => 'high',
                'reason' => 'Decision quality poor',
            ];
        }

        $efficiency = $reflection['efficiency_analysis'];
        if ($efficiency['overall_efficiency'] < 0.5) {
            $actions[] = [
                'action' => 'optimize_resource_usage',
                'priority' => 'high',
                'reason' => 'Efficiency below threshold',
            ];
        }

        if (!empty($efficiency['wastage'])) {
            foreach ($efficiency['wastage'] as $wastage) {
                $actions[] = [
                    'action' => "reduce_{$wastage}",
                    'priority' => 'medium',
                    'reason' => "Detected {$wastage}",
                ];
            }
        }

        if ($reflection['failure_analysis']['has_failures']) {
            $actions[] = [
                'action' => 'analyze_failure_patterns',
                'priority' => 'critical',
                'reason' => 'Failures detected',
            ];
        }

        if ($reflection['reasoning_drift']['has_drifts']) {
            $actions[] = [
                'action' => 'realign_reasoning',
                'priority' => 'high',
                'reason' => 'Reasoning drift detected',
            ];
        }

        return [
            'plan_id' => uniqid('improvement_plan_', true),
            'created_at' => Carbon::now()->toDateTimeString(),
            'actions' => $actions,
            'priority_actions' => array_filter($actions, fn($a) => $a['priority'] === 'critical' || $a['priority'] === 'high'),
        ];
    }

    protected function recordDecision(array $executionResult, array $reflection): void
    {
        $record = [
            'decision_id' => $executionResult['decision_id'] ?? uniqid('decision_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'execution_result' => $executionResult,
            'reflection' => $reflection,
        ];

        $this->decisionHistory[] = $record;

        if (count($this->decisionHistory) > 1000) {
            array_shift($this->decisionHistory);
        }

        if ($reflection['failure_analysis']['has_failures']) {
            $this->failureAnalysis[] = $record;
        }

        if (!empty($reflection['improvement_plan']['actions'])) {
            $this->improvementPlans[] = $reflection['improvement_plan'];
        }
    }

    public function getDecisionHistory(): array
    {
        return $this->decisionHistory;
    }

    public function getFailureAnalysis(): array
    {
        return $this->failureAnalysis;
    }

    public function getImprovementPlans(): array
    {
        return $this->improvementPlans;
    }

    public function toArray(): array
    {
        return [
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'decision_history_count' => count($this->decisionHistory),
            'failure_analysis_count' => count($this->failureAnalysis),
            'improvement_plans_count' => count($this->improvementPlans),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Self-Reflective Agent】\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Decision History: " . count($this->decisionHistory) . " records\n";
        $text .= "Failure Analysis: " . count($this->failureAnalysis) . " records\n";
        $text .= "Improvement Plans: " . count($this->improvementPlans) . " plans\n";
        $text .= "Auto-Improvement: " . ($this->config['auto_improvement'] ? '✅ Enabled' : '❌ Disabled') . "\n";

        return $text;
    }
}
