<?php

namespace App\Runtime;

class TraceRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function record(array $trace): array
    {
        $this->events->dispatch('TraceRecorded', ['trace' => $trace]);

        return [
            'id' => uniqid('trace_'),
            'trace' => $trace,
            'created_at' => now()->toIso8601String(),
        ];
    }
}
