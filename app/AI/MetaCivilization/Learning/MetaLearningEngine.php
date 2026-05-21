<?php

namespace App\AI\MetaCivilization\Learning;

use App\AI\MetaCivilization\Memory\GlobalMemoryGraph;
use App\AI\MetaCivilization\Reality\RealityExecutionKernel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MetaLearningEngine
{
    protected string $engineId;
    protected array $config;
    protected GlobalMemoryGraph $memoryGraph;
    protected RealityExecutionKernel $executionKernel;
    protected array $learningHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('meta_learning_', true);
        $this->config = array_merge([
            'strategy_refresh_interval' => 3600,
            'semantic_compression_enabled' => true,
            'reality_feedback_weight' => 0.7,
        ], $config);
        $this->memoryGraph = GlobalMemoryGraph::make($config);
        $this->executionKernel = RealityExecutionKernel::make($config);
        $this->learningHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function learnFromReality(array $plan, array $context = []): array
    {
        Log::info('[MetaLearningEngine] Learning from reality', [
            'engine_id' => $this->engineId,
        ]);

        $feedback = $this->evaluateRealityFeedback($plan, $context);
        $knowledge = [
            'plan_summary' => $plan,
            'feedback' => $feedback,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->memoryGraph->addNode('meta_learning_' . uniqid(), $knowledge, ['learning', 'reality']);
        $this->learningHistory[] = $knowledge;
        $this->updatedAt = Carbon::now();

        return $knowledge;
    }

    public function assessPlanQuality(array $plan, array $context = []): float
    {
        $quality = 0.5;
        $quality += min(0.4, count($plan) * 0.02);
        $quality += isset($context['urgency']) ? (0.1 - min(0.1, $context['urgency'] * 0.1)) : 0;
        return min(1.0, round($quality, 2));
    }

    public function recommendPlanImprovements(array $plan): array
    {
        return [
            'improvements' => [
                'increase_risk_control',
                'add_reality_feedback_loop',
                'compress_long_term_roles',
            ],
            'priority' => 'high',
        ];
    }

    public function compileRealityCommands(array $plan, array $context = []): array
    {
        $commands = [];
        foreach ($plan as $step) {
            $commands[] = [
                'system' => $step['system'] ?? RealityExecutionKernel::SYSTEM_API,
                'command' => $step['command'] ?? 'noop',
                'params' => $step['params'] ?? [],
                'priority' => $step['priority'] ?? 'normal',
            ];
        }

        return $commands;
    }

    protected function evaluateRealityFeedback(array $plan, array $context = []): array
    {
        return [
            'trend_alignment' => 0.7 + mt_rand(0, 20) / 100,
            'risk_adjustment' => 0.4 + mt_rand(0, 30) / 100,
            'execution_confidence' => 0.6 + mt_rand(0, 30) / 100,
        ];
    }

    public function getLearningHistory(): array
    {
        return $this->learningHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'history_count' => count($this->learningHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Meta Learning Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Strategy Refresh Interval: {$this->config['strategy_refresh_interval']}s\n";
        $text .= "Semantic Compression: " . ($this->config['semantic_compression_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Learning Records: " . count($this->learningHistory) . "\n";
        $text .= "🌐 Purpose: 元学习引擎 - 从现实反馈提取知识，压缩策略，驱动执行指令\n";

        return $text;
    }
}
