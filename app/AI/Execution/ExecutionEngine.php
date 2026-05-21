<?php

namespace App\AI\Execution;

use App\AI\Execution\ExecutionPlanner;
use App\AI\Execution\TaskExecutionRuntime;
use App\AI\Execution\ActionDispatcher;
use App\AI\Execution\ExecutionFeedbackLoop;
use App\AI\Execution\ExecutionSafetyGuard;
use App\AI\Execution\AutonomousDecisionEngine;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ExecutionEngine
{
    protected AutonomousDecisionEngine $decisionEngine;
    protected ExecutionPlanner $executionPlanner;
    protected TaskExecutionRuntime $taskRuntime;
    protected ActionDispatcher $actionDispatcher;
    protected ExecutionFeedbackLoop $feedbackLoop;
    protected ExecutionSafetyGuard $safetyGuard;

    protected array $executionHistory = [];
    protected array $activeTasks = [];

    public function __construct(
        AutonomousDecisionEngine $decisionEngine,
        ExecutionPlanner $executionPlanner,
        TaskExecutionRuntime $taskRuntime,
        ActionDispatcher $actionDispatcher,
        ExecutionFeedbackLoop $feedbackLoop,
        ExecutionSafetyGuard $safetyGuard
    ) {
        $this->decisionEngine = $decisionEngine;
        $this->executionPlanner = $executionPlanner;
        $this->taskRuntime = $taskRuntime;
        $this->actionDispatcher = $actionDispatcher;
        $this->feedbackLoop = $feedbackLoop;
        $this->safetyGuard = $safetyGuard;
    }

    public function runExecutionCycle(): array
    {
        $cycleId = uniqid('execution_', true);
        $startTime = microtime(true);

        Log::info('[ExecutionEngine] Starting execution cycle', ['cycle_id' => $cycleId]);

        $decisions = $this->decisionEngine->makeDecisions();

        if (!$this->safetyGuard->validateDecisions($decisions)) {
            Log::warning('[ExecutionEngine] Decisions failed safety check', ['cycle_id' => $cycleId]);
            return [
                'success' => false,
                'cycle_id' => $cycleId,
                'error' => 'Safety check failed',
            ];
        }

        $plan = $this->executionPlanner->createPlan($decisions);

        $tasks = $this->taskRuntime->executeTasks($plan);

        $actions = $this->actionDispatcher->dispatchActions($tasks);

        $feedback = $this->feedbackLoop->collectFeedback($actions);

        $this->feedbackLoop->feedBackToEvolution($feedback);

        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);

        $this->recordExecution($cycleId, $decisions, $plan, $tasks, $actions, $feedback, $duration);

        Log::info('[ExecutionEngine] Execution cycle completed', [
            'cycle_id' => $cycleId,
            'duration' => $duration,
            'task_count' => count($tasks),
        ]);

        return [
            'success' => true,
            'cycle_id' => $cycleId,
            'duration_seconds' => $duration,
            'decisions' => $decisions,
            'plan' => $plan,
            'tasks' => $tasks,
            'actions' => $actions,
            'feedback' => $feedback,
        ];
    }

    public function executeGoal(string $goal, array $constraints = []): array
    {
        $goalId = uniqid('goal_', true);

        Log::info('[ExecutionEngine] Executing goal', ['goal_id' => $goalId, 'goal' => $goal]);

        $plan = $this->executionPlanner->createGoalDrivenPlan($goal, $constraints);

        $tasks = $this->taskRuntime->executeTasks($plan);

        $actions = $this->actionDispatcher->dispatchActions($tasks);

        $feedback = $this->feedbackLoop->collectFeedback($actions);

        return [
            'success' => true,
            'goal_id' => $goalId,
            'goal' => $goal,
            'plan' => $plan,
            'tasks' => $tasks,
            'actions' => $actions,
            'feedback' => $feedback,
        ];
    }

    public function getActiveTasks(): array
    {
        return $this->activeTasks;
    }

    public function getTaskStatus(string $taskId): ?array
    {
        return $this->taskRuntime->getTaskStatus($taskId);
    }

    public function cancelTask(string $taskId): bool
    {
        return $this->taskRuntime->cancelTask($taskId);
    }

    protected function recordExecution(
        string $cycleId,
        array $decisions,
        array $plan,
        array $tasks,
        array $actions,
        array $feedback,
        float $duration
    ): void {
        $this->executionHistory[] = [
            'cycle_id' => $cycleId,
            'decisions' => $decisions,
            'plan' => $plan,
            'tasks' => $tasks,
            'actions' => $actions,
            'feedback' => $feedback,
            'duration' => $duration,
            'timestamp' => now()->toDateTimeString(),
        ];

        if (count($this->executionHistory) > 100) {
            array_shift($this->executionHistory);
        }

        Cache::put('execution:last_cycle', end($this->executionHistory), 86400);
    }

    public function getExecutionHistory(int $limit = 10): array
    {
        return array_slice($this->executionHistory, -$limit);
    }

    public function getLastCycle(): ?array
    {
        return Cache::get('execution:last_cycle');
    }

    public function getDashboardData(): array
    {
        return [
            'decision_engine' => $this->decisionEngine->getDashboardData(),
            'active_tasks' => $this->activeTasks,
            'execution_history_count' => count($this->executionHistory),
            'last_cycle' => $this->getLastCycle(),
            'safety_guard' => $this->safetyGuard->getDashboardData(),
        ];
    }

    public function pause(): void
    {
        Cache::put('execution:paused', true, 86400);
        Log::info('[ExecutionEngine] Execution paused');
    }

    public function resume(): void
    {
        Cache::forget('execution:paused');
        Log::info('[ExecutionEngine] Execution resumed');
    }

    public function isPaused(): bool
    {
        return Cache::get('execution:paused', false);
    }
}
