<?php

namespace App\AI\Execution;

class ExecutionStateMachine
{
    public const STATE_PENDING = 'pending';
    public const STATE_PLANNING = 'planning';
    public const STATE_SCHEDULING = 'scheduling';
    public const STATE_EXECUTING = 'executing';
    public const STATE_COMPLETED = 'completed';
    public const STATE_FAILED = 'failed';
    public const STATE_CANCELLED = 'cancelled';

    protected string $state;
    protected array $history;

    public function __construct()
    {
        $this->state = self::STATE_PENDING;
        $this->history = [
            ['state' => $this->state, 'timestamp' => now()->toDateTimeString()],
        ];
    }

    public function transitionTo(string $state): void
    {
        $this->state = $state;
        $this->history[] = [
            'state' => $state,
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function isFinal(): bool
    {
        return in_array($this->state, [self::STATE_COMPLETED, self::STATE_FAILED, self::STATE_CANCELLED], true);
    }
}
