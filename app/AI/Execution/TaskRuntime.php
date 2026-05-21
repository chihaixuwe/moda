<?php

namespace App\AI\Execution;

use Illuminate\Support\Facades\Log;

class TaskRuntime
{
    protected ExecutionPlanner $planner;
    protected TaskScheduler $scheduler;
    protected TaskExecutionRuntime $executor;
    protected ExecutionContext $context;
    protected ExecutionStateMachine $stateMachine;

    public function __construct(
        ExecutionPlanner $planner,
        TaskScheduler $scheduler,
        TaskExecutionRuntime $executor,
        ExecutionContext $context,
        ExecutionStateMachine $stateMachine
    ) {
        $this->planner = $planner;
        $this->scheduler = $scheduler;
        $this->executor = $executor;
        $this->context = $context;
        $this->stateMachine = $stateMachine;
    }

    public static function make(ExecutionContext $context): self
    {
        $planner = new ExecutionPlanner();
        $scheduler = new TaskScheduler();
        $executor = new TaskExecutionRuntime();
        $stateMachine = new ExecutionStateMachine();

        return new self($planner, $scheduler, $executor, $context, $stateMachine);
    }

    public function runGoals(array $goals): array
    {
        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_PLANNING);

        $plan = $this->planner->createGoalDrivenPlan(
            $goals[0]['goal'] ?? 'default_goal',
            $goals[0]['constraints'] ?? []
        );

        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_SCHEDULING);
        $plan = $this->scheduler->schedule($plan, $this->context->getContext());

        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_EXECUTING);
        $executed = $this->executor->executeTasks($plan);

        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_COMPLETED);

        Log::info('[TaskRuntime] Goal-driven execution finished', [
            'goal' => $goals[0]['goal'] ?? 'unknown',
            'executed_count' => count($executed),
        ]);

        return $executed;
    }

    public function runPlan(array $plan): array
    {
        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_SCHEDULING);
        $plan = $this->scheduler->schedule($plan, $this->context->getContext());

        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_EXECUTING);
        $executed = $this->executor->executeTasks($plan);

        $this->stateMachine->transitionTo(ExecutionStateMachine::STATE_COMPLETED);

        return $executed;
    }

    public function getState(): string
    {
        return $this->stateMachine->getState();
    }

    public function getContext(): ExecutionContext
    {
        return $this->context;
    }
}
