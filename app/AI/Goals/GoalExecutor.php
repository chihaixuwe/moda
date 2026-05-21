<?php

namespace App\AI\Goals;

use App\AI\Execution\ExecutionContext;
use App\AI\Execution\TaskRuntime;
use Illuminate\Support\Facades\Log;

class GoalExecutor
{
    protected TaskRuntime $taskRuntime;
    protected ExecutionContext $context;

    public function __construct(TaskRuntime $taskRuntime, ExecutionContext $context)
    {
        $this->taskRuntime = $taskRuntime;
        $this->context = $context;
    }

    public static function make(array $environment = [], array $userProfile = []): self
    {
        $context = new ExecutionContext([], $environment, $userProfile);
        return new self(TaskRuntime::make($context), $context);
    }

    public function executeGoals(array $goals): array
    {
        $goalData = array_map(fn($goal) => [
            'goal' => $goal instanceof Goal ? $goal->getName() : $goal['goal'] ?? 'unknown',
            'constraints' => $goal instanceof Goal ? $goal->getConstraints() : ($goal['constraints'] ?? []),
        ], $goals);

        Log::info('[GoalExecutor] Executing goals', ['goals' => array_column($goalData, 'goal')]);

        return $this->taskRuntime->runGoals($goalData);
    }

    public function getContext(): ExecutionContext
    {
        return $this->context;
    }
}
