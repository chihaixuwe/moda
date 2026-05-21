<?php

namespace App\AI\Goals;

use App\AI\Execution\ExecutionPlanner;
use App\AI\Goals\GoalPriorityEngine;
use Illuminate\Support\Facades\Log;

class GoalPlanner
{
    protected GoalPriorityEngine $priorityEngine;
    protected ExecutionPlanner $executionPlanner;

    public function __construct(GoalPriorityEngine $priorityEngine, ExecutionPlanner $executionPlanner)
    {
        $this->priorityEngine = $priorityEngine;
        $this->executionPlanner = $executionPlanner;
    }

    public static function make(): self
    {
        return new self(new GoalPriorityEngine(), new ExecutionPlanner());
    }

    public function createGoalPlan(array $goals, array $context = []): array
    {
        $rankedGoals = $this->priorityEngine->rankGoals($goals, $context);
        $topGoal = $rankedGoals[0] ?? null;

        if ($topGoal === null) {
            Log::warning('[GoalPlanner] No goal found for planning', ['context' => $context]);
            return [];
        }

        Log::info('[GoalPlanner] Selected top goal', ['goal' => $topGoal->getName()]);

        return $this->executionPlanner->createGoalDrivenPlan($topGoal->getName(), $topGoal->getConstraints());
    }

    public function scoreGoal(Goal $goal, array $context = []): float
    {
        return $this->priorityEngine->scoreGoal($goal, $context);
    }
}
