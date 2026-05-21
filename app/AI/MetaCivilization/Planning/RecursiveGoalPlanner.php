<?php

namespace App\AI\MetaCivilization\Planning;

use App\AI\MetaCivilization\Time\CivilizationTimeEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveGoalPlanner
{
    protected string $plannerId;
    protected array $config;
    protected CivilizationTimeEngine $timeEngine;
    protected array $planHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->plannerId = uniqid('goal_planner_', true);
        $this->config = array_merge([
            'max_depth' => 4,
            'branching_factor' => 3,
            'planning_horizon_years' => 100,
        ], $config);
        $this->timeEngine = CivilizationTimeEngine::make($config);
        $this->planHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function generatePlan(array $objective, array $context = []): array
    {
        Log::info('[RecursiveGoalPlanner] Generating plan', [
            'planner_id' => $this->plannerId,
            'objective' => $objective,
        ]);

        $timeline = $this->timeEngine->projectHorizon($this->config['planning_horizon_years']);
        $goals = $this->decomposeObjective($objective, $context);

        $plan = [];
        foreach ($goals as $index => $goal) {
            $plan[] = [
                'step' => $index + 1,
                'goal' => $goal,
                'system' => $goal['system'] ?? 'api',
                'command' => $goal['action'] ?? 'assess',
                'params' => $goal['params'] ?? [],
                'priority' => $goal['priority'] ?? 'normal',
                'timeline' => $timeline[$index % count($timeline)] ?? end($timeline),
            ];
        }

        $this->planHistory[] = $plan;
        $this->updatedAt = Carbon::now();

        return $plan;
    }

    protected function decomposeObjective(array $objective, array $context): array
    {
        $base = $objective['description'] ?? 'unknown_objective';
        $parts = [];

        for ($i = 0; $i < min($this->config['branching_factor'], 4); $i++) {
            $parts[] = [
                'description' => "{$base} - subgoal {$i}",
                'action' => 'execute_' . strtolower(str_replace(' ', '_', $base)),
                'system' => $context['preferred_system'] ?? 'api',
                'params' => $context['params'] ?? [],
                'priority' => $i === 0 ? 'high' : 'normal',
            ];
        }

        return $parts;
    }

    public function summarizePlan(array $plan): string
    {
        return 'Plan with ' . count($plan) . ' steps; first step: ' . ($plan[0]['goal']['description'] ?? 'unset');
    }

    public function getPlanHistory(): array
    {
        return $this->planHistory;
    }

    public function toArray(): array
    {
        return [
            'planner_id' => $this->plannerId,
            'config' => $this->config,
            'plan_count' => count($this->planHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Recursive Goal Planner】\n";
        $text .= "Planner ID: {$this->plannerId}\n";
        $text .= "Horizon Years: {$this->config['planning_horizon_years']}\n";
        $text .= "Max Depth: {$this->config['max_depth']}\n";
        $text .= "Plans Generated: " . count($this->planHistory) . "\n";
        $text .= "🧭 Purpose: 递归目标规划器 - 将元目标拆解为现实执行步骤\n";

        return $text;
    }
}
