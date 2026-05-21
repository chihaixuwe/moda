<?php

namespace App\AI\Cognitive\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\Cognitive\Core\MetaManagementEngine;
use App\AI\Cognitive\Memory\OrganizationalMemory;
use App\AI\Cognitive\Evolution\SelfOptimizationDirector;

class CognitiveKernel
{
    protected string $kernelId;
    protected MetaManagementEngine $metaManagement;
    protected OrganizationalMemory $organizationalMemory;
    protected SelfOptimizationDirector $selfOptimization;
    protected array $config;
    protected array $activeAgents;
    protected array $currentGoals;
    protected bool $isRunning;
    protected int $cycleCount;
    protected array $cycleHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const GOAL_SURVIVE = 'survive';
    public const GOAL_EXPAND = 'expand';
    public const GOAL_STABILIZE = 'stabilize';
    public const GOAL_LEARN = 'learn';
    public const GOAL_OPTIMIZE_CIVILIZATION = 'optimize_civilization';

    public function __construct(
        MetaManagementEngine $metaManagement = null,
        OrganizationalMemory $organizationalMemory = null,
        SelfOptimizationDirector $selfOptimization = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('cognitive_kernel_', true);
        $this->metaManagement = $metaManagement ?? MetaManagementEngine::make();
        $this->organizationalMemory = $organizationalMemory ?? OrganizationalMemory::make();
        $this->selfOptimization = $selfOptimization ?? SelfOptimizationDirector::make();
        $this->config = array_merge([
            'cycle_interval' => 60,
            'max_cycles' => 1000,
            'enable_auto_evolution' => true,
            'enable_goal_mutation' => true,
        ], $config);
        $this->activeAgents = [];
        $this->currentGoals = [
            self::GOAL_SURVIVE => 1.0,
            self::GOAL_EXPAND => 0.8,
            self::GOAL_STABILIZE => 0.9,
            self::GOAL_LEARN => 1.0,
            self::GOAL_OPTIMIZE_CIVILIZATION => 0.7,
        ];
        $this->isRunning = false;
        $this->cycleCount = 0;
        $this->cycleHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        MetaManagementEngine $metaManagement = null,
        OrganizationalMemory $organizationalMemory = null,
        SelfOptimizationDirector $selfOptimization = null,
        array $config = []
    ): self {
        return new self($metaManagement, $organizationalMemory, $selfOptimization, $config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function runCycle(): array
    {
        $this->cycleCount++;
        $this->isRunning = true;

        Log::info("[CognitiveKernel] Starting cognitive cycle #{$this->cycleCount}", [
            'kernel_id' => $this->kernelId,
        ]);

        $cycleResult = [
            'cycle_id' => uniqid('cognitive_cycle_', true),
            'cycle_number' => $this->cycleCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            $cycleResult['phase_1_perceive'] = $this->perceiveReality();
            $cycleResult['phase_2_evaluate'] = $this->evaluateSelf();
            $cycleResult['phase_3_optimize'] = $this->optimizeStrategies();
            $cycleResult['phase_4_mutate'] = $this->mutateGoals();
            $cycleResult['phase_5_coordinate'] = $this->coordinateAgents();
            $cycleResult['phase_6_evolve'] = $this->evolveArchitecture();
            $cycleResult['phase_7_learn'] = $this->learn();

            $cycleResult['status'] = 'completed';
            $cycleResult['success'] = true;
        } catch (\Exception $e) {
            Log::error("[CognitiveKernel] Cognitive cycle failed", [
                'error' => $e->getMessage(),
            ]);
            $cycleResult['status'] = 'failed';
            $cycleResult['error'] = $e->getMessage();
            $cycleResult['success'] = false;
        }

        $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();
        $this->cycleHistory[] = $cycleResult;
        $this->isRunning = false;
        $this->updatedAt = Carbon::now();

        Log::info("[CognitiveKernel] Cognitive cycle #{$this->cycleCount} complete", [
            'success' => $cycleResult['success'] ?? false,
        ]);

        return $cycleResult;
    }

    protected function perceiveReality(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'perception_type' => 'reality_sense',
            'data_points' => [
                'market_state',
                'agent_performance',
                'system_health',
                'resource_usage',
            ],
        ];
    }

    protected function evaluateSelf(): array
    {
        $evaluation = $this->metaManagement->evaluate($this->activeAgents);
        return $evaluation;
    }

    protected function optimizeStrategies(): array
    {
        $optimization = $this->selfOptimization->optimize();
        return $optimization;
    }

    protected function mutateGoals(): array
    {
        if (!$this->config['enable_goal_mutation']) {
            return [
                'goal_mutation' => 'disabled',
                'current_goals' => $this->currentGoals,
            ];
        }

        foreach ($this->currentGoals as $goal => $priority) {
            $mutation = (mt_rand(-5, 5) / 100);
            $this->currentGoals[$goal] = max(0.1, min(1.0, $priority + $mutation));
        }

        arsort($this->currentGoals);

        return [
            'goal_mutation' => 'enabled',
            'mutated_goals' => $this->currentGoals,
        ];
    }

    protected function coordinateAgents(): array
    {
        return [
            'coordination_type' => 'agent_management',
            'active_agents' => count($this->activeAgents),
            'coordination_actions' => [
                'reassign_tasks',
                'balance_load',
                'optimize_communication',
            ],
        ];
    }

    protected function evolveArchitecture(): array
    {
        if (!$this->config['enable_auto_evolution']) {
            return [
                'architecture_evolution' => 'disabled',
            ];
        }

        return [
            'architecture_evolution' => 'enabled',
            'evolution_actions' => [
                'analyze_performance',
                'identify_bottlenecks',
                'propose_improvements',
            ],
        ];
    }

    protected function learn(): array
    {
        $learning = [
            'learning_type' => 'organizational_learning',
            'memory_updates' => $this->organizationalMemory->storeCycle($this->cycleCount),
        ];

        return $learning;
    }

    public function getCurrentGoals(): array
    {
        return $this->currentGoals;
    }

    public function getCycleCount(): int
    {
        return $this->cycleCount;
    }

    public function isRunning(): bool
    {
        return $this->isRunning;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'cycle_count' => $this->cycleCount,
            'is_running' => $this->isRunning,
            'current_goals' => $this->currentGoals,
            'active_agents' => count($this->activeAgents),
            'meta_management' => $this->metaManagement->toArray(),
            'organizational_memory' => $this->organizationalMemory->toArray(),
            'self_optimization' => $this->selfOptimization->toArray(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🧠 Cognitive Kernel\n";
        $text .= "  (认知总控核心)\n";
        $text .= "========================================\n\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Cycle Count: {$this->cycleCount}\n";
        $text .= "Running: " . ($this->isRunning ? '✅ Yes' : '❌ No') . "\n\n";

        $text .= "--- Current Goals ---\n";
        foreach ($this->currentGoals as $goal => $priority) {
            $text .= "  {$goal}: " . number_format($priority * 100, 1) . "%\n";
        }
        $text .= "\n";

        $text .= "--- Core Systems ---\n";
        $text .= $this->metaManagement->toText() . "\n";
        $text .= $this->organizationalMemory->toText() . "\n";
        $text .= $this->selfOptimization->toText() . "\n";

        $text .= "========================================\n";
        $text .= "  Cognitive Loop = Perceive → Evaluate → Optimize → Mutate → Coordinate → Evolve → Learn\n";
        $text .= "========================================\n";

        return $text;
    }
}
