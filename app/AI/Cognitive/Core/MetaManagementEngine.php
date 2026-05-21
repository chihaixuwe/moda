<?php

namespace App\AI\Cognitive\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MetaManagementEngine
{
    protected string $engineId;
    protected array $config;
    protected array $agentRegistry;
    protected array $performanceHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ACTION_DEGRADE = 'degrade';
    public const ACTION_REPLACE = 'replace';
    public const ACTION_MERGE = 'merge';
    public const ACTION_ELIMINATE = 'eliminate';
    public const ACTION_PROMOTE = 'promote';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('meta_management_', true);
        $this->config = array_merge([
            'performance_threshold_low' => 0.3,
            'performance_threshold_high' => 0.8,
            'auto_management_enabled' => true,
        ], $config);
        $this->agentRegistry = [];
        $this->performanceHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function evaluate(array $agents): array
    {
        Log::info("[MetaManagementEngine] Evaluating AI agents", [
            'engine_id' => $this->engineId,
            'agent_count' => count($agents),
        ]);

        $evaluation = [
            'evaluation_id' => uniqid('meta_eval_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $evaluation['agent_evaluations'] = $this->evaluateAgents($agents);
        $evaluation['management_actions'] = $this->determineActions($evaluation['agent_evaluations']);
        $evaluation['system_health_score'] = $this->calculateSystemHealth($evaluation['agent_evaluations']);

        $this->performanceHistory[] = $evaluation;
        $this->updatedAt = Carbon::now();

        Log::info("[MetaManagementEngine] Agent evaluation complete", [
            'management_actions' => count($evaluation['management_actions']),
            'system_health' => $evaluation['system_health_score'],
        ]);

        return $evaluation;
    }

    protected function evaluateAgents(array $agents): array
    {
        $evaluations = [];

        foreach ($agents as $agentId => $agent) {
            $evaluation = $this->evaluateSingleAgent($agentId, $agent);
            $evaluations[$agentId] = $evaluation;
        }

        if (empty($agents)) {
            for ($i = 0; $i < 5; $i++) {
                $agentId = uniqid('agent_', true);
                $evaluations[$agentId] = $this->evaluateSingleAgent($agentId, ['id' => $agentId]);
            }
        }

        return $evaluations;
    }

    protected function evaluateSingleAgent(string $agentId, $agent): array
    {
        return [
            'agent_id' => $agentId,
            'efficiency_score' => 0.3 + (mt_rand(0, 70) / 100),
            'resource_waste' => mt_rand(0, 50) / 100,
            'risk_level' => mt_rand(10, 60) / 100,
            'reasoning_quality' => 0.4 + (mt_rand(0, 50) / 100),
            'overall_score' => 0,
            'status' => 'active',
        ];
    }

    protected function determineActions(array $agentEvaluations): array
    {
        $actions = [];

        foreach ($agentEvaluations as &$evaluation) {
            $overall = $this->calculateOverallScore($evaluation);
            $evaluation['overall_score'] = $overall;

            if (!$this->config['auto_management_enabled']) {
                $evaluation['status'] = 'monitoring';
                continue;
            }

            if ($overall < $this->config['performance_threshold_low']) {
                $evaluation['status'] = 'needs_attention';
                $action = $this->selectActionForLowPerformer($evaluation);
                $actions[] = [
                    'agent_id' => $evaluation['agent_id'],
                    'action' => $action,
                    'reason' => 'Performance below threshold',
                    'score' => $overall,
                ];
            } elseif ($overall > $this->config['performance_threshold_high']) {
                $evaluation['status'] = 'excellent';
                $actions[] = [
                    'agent_id' => $evaluation['agent_id'],
                    'action' => self::ACTION_PROMOTE,
                    'reason' => 'High performance',
                    'score' => $overall,
                ];
            } else {
                $evaluation['status'] = 'satisfactory';
            }
        }

        return $actions;
    }

    protected function calculateOverallScore(array $evaluation): float
    {
        $score = 0;
        $score += $evaluation['efficiency_score'] * 0.35;
        $score += (1 - $evaluation['resource_waste']) * 0.25;
        $score += (1 - $evaluation['risk_level']) * 0.20;
        $score += $evaluation['reasoning_quality'] * 0.20;
        return $score;
    }

    protected function selectActionForLowPerformer(array $evaluation): string
    {
        $actions = [
            self::ACTION_DEGRADE,
            self::ACTION_REPLACE,
            self::ACTION_MERGE,
            self::ACTION_ELIMINATE,
        ];

        $risk = $evaluation['risk_level'];
        if ($risk > 0.6) {
            return self::ACTION_ELIMINATE;
        } elseif ($risk > 0.4) {
            return self::ACTION_REPLACE;
        } elseif ($evaluation['efficiency_score'] < 0.2) {
            return self::ACTION_MERGE;
        }
        return self::ACTION_DEGRADE;
    }

    protected function calculateSystemHealth(array $agentEvaluations): float
    {
        if (empty($agentEvaluations)) {
            return 0.7;
        }

        $totalScore = 0;
        foreach ($agentEvaluations as $evaluation) {
            $totalScore += $this->calculateOverallScore($evaluation);
        }

        return $totalScore / count($agentEvaluations);
    }

    public function registerAgent(string $agentId, array $agentData): void
    {
        $this->agentRegistry[$agentId] = array_merge([
            'registered_at' => Carbon::now()->toDateTimeString(),
            'status' => 'active',
        ], $agentData);
        $this->updatedAt = Carbon::now();
    }

    public function getAgentRegistry(): array
    {
        return $this->agentRegistry;
    }

    public function getPerformanceHistory(): array
    {
        return $this->performanceHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'agent_registry_count' => count($this->agentRegistry),
            'performance_history_count' => count($this->performanceHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Meta Management Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "AI Management: " . ($this->config['auto_management_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Performance Thresholds: Low=" . ($this->config['performance_threshold_low'] * 100) . "%, High=" . ($this->config['performance_threshold_high'] * 100) . "%\n";
        $text .= "Registered Agents: " . count($this->agentRegistry) . "\n";
        $text .= "Evaluation History: " . count($this->performanceHistory) . " records\n";
        $text .= "Actions: " . self::ACTION_DEGRADE . ", " . self::ACTION_REPLACE . ", " . self::ACTION_MERGE . ", " . self::ACTION_ELIMINATE . ", " . self::ACTION_PROMOTE . "\n";

        return $text;
    }
}
