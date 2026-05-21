<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CognitiveStateMachine
{
    protected string $machineId;

    protected array $states;

    protected array $transitions;

    protected string $currentState;

    protected array $stateHistory;

    protected array $stateData;

    public const STATE_OBSERVING = 'observing';
    public const STATE_REASONING = 'reasoning';
    public const STATE_PLANNING = 'planning';
    public const STATE_EXECUTING = 'executing';
    public const STATE_REFLECTING = 'reflecting';
    public const STATE_LEARNING = 'learning';
    public const STATE_IDLE = 'idle';
    public const STATE_ERROR = 'error';
    public const STATE_SLEEPING = 'sleeping';

    public const TRANSITION_OBSERVE_TO_REASON = 'observe_to_reason';
    public const TRANSITION_REASON_TO_PLAN = 'reason_to_plan';
    public const TRANSITION_PLAN_TO_EXECUTE = 'plan_to_execute';
    public const TRANSITION_EXECUTE_TO_REFLECT = 'execute_to_reflect';
    public const TRANSITION_REFLECT_TO_LEARN = 'reflect_to_learn';
    public const TRANSITION_LEARN_TO_OBSERVE = 'learn_to_observe';
    public const TRANSITION_ANY_TO_IDLE = 'any_to_idle';
    public const TRANSITION_ANY_TO_ERROR = 'any_to_error';
    public const TRANSITION_ERROR_TO_OBSERVE = 'error_to_observe';
    public const TRANSITION_TO_SLEEP = 'to_sleep';
    public const TRANSITION_FROM_SLEEP = 'from_sleep';

    public function __construct()
    {
        $this->machineId = uniqid('cognitive_machine_', true);
        $this->states = $this->initializeStates();
        $this->transitions = $this->initializeTransitions();
        $this->currentState = self::STATE_IDLE;
        $this->stateHistory = [];
        $this->stateData = [];

        Log::info('[CognitiveStateMachine] Cognitive State Machine initialized', [
            'machine_id' => $this->machineId,
            'initial_state' => $this->currentState,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeStates(): array
    {
        return [
            self::STATE_OBSERVING => [
                'name' => 'Observing',
                'description' => 'Gathering and processing sensory input',
                'cognitive_load' => 0.3,
                'energy_consumption' => 'low',
                'allowed_transitions' => [self::STATE_REASONING, self::STATE_IDLE, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_REASONING => [
                'name' => 'Reasoning',
                'description' => 'Analyzing, inferring, and making sense of information',
                'cognitive_load' => 0.7,
                'energy_consumption' => 'high',
                'allowed_transitions' => [self::STATE_PLANNING, self::STATE_REFLECTING, self::STATE_OBSERVING, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_PLANNING => [
                'name' => 'Planning',
                'description' => 'Formulating strategies and action plans',
                'cognitive_load' => 0.8,
                'energy_consumption' => 'high',
                'allowed_transitions' => [self::STATE_EXECUTING, self::STATE_REASONING, self::STATE_OBSERVING, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_EXECUTING => [
                'name' => 'Executing',
                'description' => 'Carrying out planned actions and decisions',
                'cognitive_load' => 0.5,
                'energy_consumption' => 'medium',
                'allowed_transitions' => [self::STATE_REFLECTING, self::STATE_OBSERVING, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_REFLECTING => [
                'name' => 'Reflecting',
                'description' => 'Analyzing outcomes and evaluating performance',
                'cognitive_load' => 0.6,
                'energy_consumption' => 'medium',
                'allowed_transitions' => [self::STATE_LEARNING, self::STATE_REASONING, self::STATE_OBSERVING, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_LEARNING => [
                'name' => 'Learning',
                'description' => 'Updating knowledge and improving models',
                'cognitive_load' => 0.9,
                'energy_consumption' => 'very_high',
                'allowed_transitions' => [self::STATE_OBSERVING, self::STATE_IDLE, self::STATE_ERROR, self::STATE_SLEEPING],
            ],
            self::STATE_IDLE => [
                'name' => 'Idle',
                'description' => 'Waiting for input or next task',
                'cognitive_load' => 0.1,
                'energy_consumption' => 'very_low',
                'allowed_transitions' => [self::STATE_OBSERVING, self::STATE_REASONING, self::STATE_SLEEPING, self::STATE_ERROR],
            ],
            self::STATE_ERROR => [
                'name' => 'Error',
                'description' => 'Recovering from error state',
                'cognitive_load' => 0.4,
                'energy_consumption' => 'medium',
                'allowed_transitions' => [self::STATE_OBSERVING, self::STATE_IDLE, self::STATE_SLEEPING],
            ],
            self::STATE_SLEEPING => [
                'name' => 'Sleeping',
                'description' => 'Low-power maintenance and consolidation',
                'cognitive_load' => 0.05,
                'energy_consumption' => 'minimum',
                'allowed_transitions' => [self::STATE_OBSERVING, self::STATE_IDLE],
            ],
        ];
    }

    protected function initializeTransitions(): array
    {
        return [
            self::TRANSITION_OBSERVE_TO_REASON => [
                'from' => self::STATE_OBSERVING,
                'to' => self::STATE_REASONING,
                'trigger' => 'sufficient_input',
                'condition' => 'confidence > 0.5',
            ],
            self::TRANSITION_REASON_TO_PLAN => [
                'from' => self::STATE_REASONING,
                'to' => self::STATE_PLANNING,
                'trigger' => 'conclusion_reached',
                'condition' => 'reasoning_complete',
            ],
            self::TRANSITION_PLAN_TO_EXECUTE => [
                'from' => self::STATE_PLANNING,
                'to' => self::STATE_EXECUTING,
                'trigger' => 'plan_ready',
                'condition' => 'plan_approved',
            ],
            self::TRANSITION_EXECUTE_TO_REFLECT => [
                'from' => self::STATE_EXECUTING,
                'to' => self::STATE_REFLECTING,
                'trigger' => 'action_complete',
                'condition' => 'results_available',
            ],
            self::TRANSITION_REFLECT_TO_LEARN => [
                'from' => self::STATE_REFLECTING,
                'to' => self::STATE_LEARNING,
                'trigger' => 'lessons_identified',
                'condition' => 'learning_needed',
            ],
            self::TRANSITION_LEARN_TO_OBSERVE => [
                'from' => self::STATE_LEARNING,
                'to' => self::STATE_OBSERVING,
                'trigger' => 'learning_complete',
                'condition' => 'knowledge_updated',
            ],
            self::TRANSITION_ANY_TO_IDLE => [
                'from' => '*',
                'to' => self::STATE_IDLE,
                'trigger' => 'no_input',
                'condition' => 'timeout_reached',
            ],
            self::TRANSITION_ANY_TO_ERROR => [
                'from' => '*',
                'to' => self::STATE_ERROR,
                'trigger' => 'error_occurred',
                'condition' => 'exception_caught',
            ],
            self::TRANSITION_ERROR_TO_OBSERVE => [
                'from' => self::STATE_ERROR,
                'to' => self::STATE_OBSERVING,
                'trigger' => 'error_resolved',
                'condition' => 'recovery_successful',
            ],
            self::TRANSITION_TO_SLEEP => [
                'from' => '*',
                'to' => self::STATE_SLEEPING,
                'trigger' => 'maintenance_time',
                'condition' => 'low_activity',
            ],
            self::TRANSITION_FROM_SLEEP => [
                'from' => self::STATE_SLEEPING,
                'to' => self::STATE_OBSERVING,
                'trigger' => 'wake_signal',
                'condition' => 'maintenance_complete',
            ],
        ];
    }

    public function transitionTo(string $newState, array $data = []): array
    {
        $transitionId = uniqid('transition_', true);

        Log::info('[CognitiveStateMachine] Attempting state transition', [
            'transition_id' => $transitionId,
            'from' => $this->currentState,
            'to' => $newState,
        ]);

        $result = [
            'transition_id' => $transitionId,
            'machine_id' => $this->machineId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'from_state' => $this->currentState,
            'to_state' => $newState,
            'success' => false,
            'reason' => null,
        ];

        if (!$this->canTransitionTo($newState)) {
            $result['reason'] = "Transition from {$this->currentState} to {$newState} is not allowed";

            Log::warning('[CognitiveStateMachine] Invalid transition attempt', [
                'transition_id' => $transitionId,
                'from' => $this->currentState,
                'to' => $newState,
                'reason' => $result['reason'],
            ]);

            return $result;
        }

        $oldState = $this->currentState;
        $this->exitState($oldState);
        $this->currentState = $newState;
        $this->enterState($newState, $data);
        $this->recordStateTransition($oldState, $newState, $data);

        $result['success'] = true;

        Log::info('[CognitiveStateMachine] State transition successful', [
            'transition_id' => $transitionId,
            'from' => $oldState,
            'to' => $newState,
        ]);

        return $result;
    }

    protected function canTransitionTo(string $newState): bool
    {
        $currentStateConfig = $this->states[$this->currentState] ?? null;

        if (!$currentStateConfig) {
            return false;
        }

        $allowedTransitions = $currentStateConfig['allowed_transitions'] ?? [];

        return in_array($newState, $allowedTransitions) || in_array('*', $allowedTransitions);
    }

    protected function exitState(string $state): void
    {
        Log::info('[CognitiveStateMachine] Exiting state', [
            'state' => $state,
            'duration' => $this->getCurrentStateDuration(),
        ]);
    }

    protected function enterState(string $state, array $data = []): void
    {
        Log::info('[CognitiveStateMachine] Entering state', [
            'state' => $state,
            'data_keys' => array_keys($data),
        ]);

        $this->stateData[$state] = array_merge($this->stateData[$state] ?? [], $data);
        $this->stateData[$state]['entered_at'] = Carbon::now()->toDateTimeString();
    }

    protected function recordStateTransition(string $fromState, string $toState, array $data = []): void
    {
        $this->stateHistory[] = [
            'from' => $fromState,
            'to' => $toState,
            'data' => $data,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->stateHistory) > 1000) {
            array_shift($this->stateHistory);
        }
    }

    public function getCurrentState(): string
    {
        return $this->currentState;
    }

    public function getCurrentStateConfig(): ?array
    {
        return $this->states[$this->currentState] ?? null;
    }

    public function getCurrentStateDuration(): int
    {
        $stateData = $this->stateData[$this->currentState] ?? null;

        if (!$stateData || !isset($stateData['entered_at'])) {
            return 0;
        }

        $enteredAt = Carbon::parse($stateData['entered_at']);
        return $enteredAt->diffInSeconds(Carbon::now());
    }

    public function getStateData(string $state = null): array
    {
        $targetState = $state ?? $this->currentState;
        return $this->stateData[$targetState] ?? [];
    }

    public function getStateHistory(int $limit = 20): array
    {
        return array_slice(array_reverse($this->stateHistory), 0, $limit);
    }

    public function getMostFrequentState(int $limit = 5): array
    {
        $stateCounts = [];

        foreach ($this->stateHistory as $transition) {
            $state = $transition['to'];
            if (!isset($stateCounts[$state])) {
                $stateCounts[$state] = 0;
            }
            $stateCounts[$state]++;
        }

        arsort($stateCounts);

        return array_slice($stateCounts, 0, $limit, true);
    }

    public function getStates(): array
    {
        return $this->states;
    }

    public function getTransitions(): array
    {
        return $this->transitions;
    }

    public function isInState(string $state): bool
    {
        return $this->currentState === $state;
    }

    public function isObserving(): bool
    {
        return $this->isInState(self::STATE_OBSERVING);
    }

    public function isReasoning(): bool
    {
        return $this->isInState(self::STATE_REASONING);
    }

    public function isPlanning(): bool
    {
        return $this->isInState(self::STATE_PLANNING);
    }

    public function isExecuting(): bool
    {
        return $this->isInState(self::STATE_EXECUTING);
    }

    public function isReflecting(): bool
    {
        return $this->isInState(self::STATE_REFLECTING);
    }

    public function isLearning(): bool
    {
        return $this->isInState(self::STATE_LEARNING);
    }

    public function isIdle(): bool
    {
        return $this->isInState(self::STATE_IDLE);
    }

    public function isInError(): bool
    {
        return $this->isInState(self::STATE_ERROR);
    }

    public function isSleeping(): bool
    {
        return $this->isInState(self::STATE_SLEEPING);
    }

    public function toArray(): array
    {
        return [
            'machine_id' => $this->machineId,
            'current_state' => $this->currentState,
            'current_state_duration_seconds' => $this->getCurrentStateDuration(),
            'states_count' => count($this->states),
            'transitions_count' => count($this->transitions),
            'history_count' => count($this->stateHistory),
            'states' => $this->states,
        ];
    }
}
