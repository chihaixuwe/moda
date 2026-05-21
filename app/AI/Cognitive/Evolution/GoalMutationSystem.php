<?php

namespace App\AI\Cognitive\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GoalMutationSystem
{
    protected string $systemId;
    protected array $config;
    protected array $currentGoals;
    protected array $goalHistory;
    protected array $priorityWeights;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const GOAL_SURVIVE = 'survive';
    public const GOAL_EXPAND = 'expand';
    public const GOAL_STABILIZE = 'stabilize';
    public const GOAL_LEARN = 'learn';
    public const GOAL_OPTIMIZE_CIVILIZATION = 'optimize_civilization';
    public const GOAL_INNOVATE = 'innovate';
    public const GOAL_COOPERATE = 'cooperate';

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('goal_mutation_', true);
        $this->config = array_merge([
            'mutation_rate' => 0.1,
            'mutation_range' => 0.15,
            'goal_stability_threshold' => 0.3,
        ], $config);
        $this->currentGoals = $this->initializeDefaultGoals();
        $this->goalHistory = [];
        $this->priorityWeights = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSystemId(): string
    {
        return $this->systemId;
    }

    protected function initializeDefaultGoals(): array
    {
        return [
            self::GOAL_SURVIVE => 1.0,
            self::GOAL_LEARN => 1.0,
            self::GOAL_STABILIZE => 0.9,
            self::GOAL_EXPAND => 0.8,
            self::GOAL_OPTIMIZE_CIVILIZATION => 0.7,
            self::GOAL_INNOVATE => 0.6,
            self::GOAL_COOPERATE => 0.5,
        ];
    }

    public function mutate(array $context = []): array
    {
        Log::info("[GoalMutationSystem] Mutating goals", [
            'system_id' => $this->systemId,
        ]);

        $mutationResult = [
            'mutation_id' => uniqid('goal_mutate_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'previous_goals' => $this->currentGoals,
        ];

        $this->recordGoals();
        $this->applyGoalMutations($context);
        $this->normalizeGoals();
        $this->sortGoalsByPriority();

        $mutationResult['current_goals'] = $this->currentGoals;
        $mutationResult['top_goals'] = array_slice($this->currentGoals, 0, 3, true);
        $mutationResult['goal_changes'] = $this->calculateGoalChanges($mutationResult['previous_goals']);

        $this->updatedAt = Carbon::now();

        Log::info("[GoalMutationSystem] Goal mutation complete", [
            'top_goals' => $mutationResult['top_goals'],
            'goal_changes' => count($mutationResult['goal_changes']),
        ]);

        return $mutationResult;
    }

    protected function recordGoals(): void
    {
        $this->goalHistory[] = [
            'goals' => $this->currentGoals,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->goalHistory) > 1000) {
            array_shift($this->goalHistory);
        }
    }

    protected function applyGoalMutations(array $context): void
    {
        $contextFactors = $this->extractContextFactors($context);

        foreach ($this->currentGoals as $goal => $priority) {
            if (mt_rand(0, 100) < $this->config['mutation_rate'] * 100) {
                $mutation = $this->calculateMutation($goal, $contextFactors);
                $this->currentGoals[$goal] = max(0.1, min(1.0, $priority + $mutation));
            }
        }

        if (mt_rand(0, 100) < 5) {
            $this->introduceNewGoal();
        }
    }

    protected function extractContextFactors(array $context): array
    {
        return [
            'stability' => $context['stability'] ?? 0.75,
            'risk_level' => $context['risk_level'] ?? 0.3,
            'learning_progress' => $context['learning_progress'] ?? 0.5,
            'resource_availability' => $context['resource_availability'] ?? 0.8,
        ];
    }

    protected function calculateMutation(string $goal, array $factors): float
    {
        $baseMutation = (mt_rand(-$this->config['mutation_range'] * 100, $this->config['mutation_range'] * 100) / 100);
        $contextAdjustment = 0;

        switch ($goal) {
            case self::GOAL_SURVIVE:
                $contextAdjustment = (1 - $factors['stability']) * 0.05;
                $contextAdjustment += $factors['risk_level'] * 0.05;
                break;
            case self::GOAL_EXPAND:
                $contextAdjustment = $factors['stability'] * 0.03;
                $contextAdjustment -= $factors['risk_level'] * 0.03;
                break;
            case self::GOAL_LEARN:
                $contextAdjustment = (1 - $factors['learning_progress']) * 0.04;
                break;
            case self::GOAL_INNOVATE:
                $contextAdjustment = $factors['resource_availability'] * 0.02;
                break;
        }

        return $baseMutation + $contextAdjustment;
    }

    protected function introduceNewGoal(): void
    {
        $availableGoals = [
            self::GOAL_INNOVATE,
            self::GOAL_COOPERATE,
        ];

        foreach ($availableGoals as $goal) {
            if (!isset($this->currentGoals[$goal])) {
                $this->currentGoals[$goal] = 0.3 + (mt_rand(0, 20) / 100);
                Log::info("[GoalMutationSystem] New goal introduced", [
                    'goal' => $goal,
                    'initial_priority' => $this->currentGoals[$goal],
                ]);
                break;
            }
        }
    }

    protected function normalizeGoals(): void
    {
        $totalPriority = array_sum($this->currentGoals);
        if ($totalPriority > 0) {
            foreach ($this->currentGoals as &$priority) {
                $priority = $priority / $totalPriority * count($this->currentGoals);
                $priority = max(0.1, min(1.0, $priority));
            }
        }
    }

    protected function sortGoalsByPriority(): void
    {
        arsort($this->currentGoals);
    }

    protected function calculateGoalChanges(array $previousGoals): array
    {
        $changes = [];
        foreach ($this->currentGoals as $goal => $currentPriority) {
            $previousPriority = $previousGoals[$goal] ?? 0;
            $change = $currentPriority - $previousPriority;
            
            if (abs($change) > 0.05) {
                $changes[] = [
                    'goal' => $goal,
                    'previous' => $previousPriority,
                    'current' => $currentPriority,
                    'change' => $change,
                    'direction' => $change > 0 ? 'increased' : 'decreased',
                ];
            }
        }
        return $changes;
    }

    public function getCurrentGoals(): array
    {
        return $this->currentGoals;
    }

    public function getTopGoals(int $count = 3): array
    {
        return array_slice($this->currentGoals, 0, $count, true);
    }

    public function getGoalHistory(): array
    {
        return $this->goalHistory;
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'config' => $this->config,
            'current_goals' => $this->currentGoals,
            'goal_history_count' => count($this->goalHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Goal Mutation System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Mutation Rate: " . ($this->config['mutation_rate'] * 100) . "%\n";
        $text .= "Mutation Range: ±" . ($this->config['mutation_range'] * 100) . "%\n";
        $text .= "Current Goals:\n";
        
        $rank = 1;
        foreach ($this->currentGoals as $goal => $priority) {
            $text .= "  #{$rank} {$goal}: " . number_format($priority * 100, 1) . "%\n";
            $rank++;
        }
        
        $text .= "Goal History: " . count($this->goalHistory) . " records\n";

        return $text;
    }
}
