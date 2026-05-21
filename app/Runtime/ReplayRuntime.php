<?php

namespace App\Runtime;

class ReplayRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function replay(string $traceId): array
    {
        $this->events->dispatch('ReplayStarted', ['trace_id' => $traceId]);

        return [
            'trace_id' => $traceId,
            'status' => 'replayed',
            'timeline' => [
                ['step' => 'started', 'timestamp' => now()->toIso8601String()],
                ['step' => 'replayed', 'timestamp' => now()->addSeconds(1)->toIso8601String()],
            ],
        ];
    }
}
