<?php

namespace App\Runtime;

class StreamRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function stream(array $messages): array
    {
        $streamed = [];
        foreach ($messages as $message) {
            $chunk = [
                'type' => 'stream.chunk',
                'message' => $message,
                'timestamp' => now()->toIso8601String(),
            ];
            $this->events->dispatch('StreamChunkGenerated', $chunk);
            $streamed[] = $chunk;
        }

        return [
            'status' => 'streaming',
            'chunks' => $streamed,
        ];
    }
}
