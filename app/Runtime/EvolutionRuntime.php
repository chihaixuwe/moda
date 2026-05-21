<?php

namespace App\Runtime;

class EvolutionRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function evolve(array $idea): array
    {
        $this->events->dispatch('EvolutionRuntimeStarted', ['idea' => $idea]);

        return [
            'original' => $idea,
            'mutated' => array_merge($idea, ['evolved' => true, 'timestamp' => now()->toIso8601String()]),
        ];
    }
}
