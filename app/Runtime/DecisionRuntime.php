<?php

namespace App\Runtime;

class DecisionRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function forecast(array $context): array
    {
        $this->events->dispatch('DecisionRuntimeStarted', ['context' => $context]);

        return [
            'status' => 'completed',
            'context' => $context,
            'forecast' => [
                'recommended_reorder' => rand(5, 25),
                'expected_consumption' => rand(20, 120),
                'confidence' => rand(72, 98) . '%',
            ],
        ];
    }
}
