<?php

namespace App\Runtime;

class EventBus
{
    protected array $events = [];

    public function dispatch(string $type, array $payload = []): array
    {
        $event = [
            'type' => $type,
            'payload' => $payload,
            'timestamp' => now()->toIso8601String(),
        ];

        $this->events[] = $event;

        return $event;
    }

    public function all(): array
    {
        return $this->events;
    }

    public function latest(): ?array
    {
        return end($this->events) ?: null;
    }
}
