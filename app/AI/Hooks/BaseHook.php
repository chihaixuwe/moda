<?php

namespace App\AI\Hooks;

use App\AI\Runtime\AIEventBus;

abstract class BaseHook
{
    protected AIEventBus $eventBus;

    public function __construct(AIEventBus $eventBus)
    {
        $this->eventBus = $eventBus;
    }

    protected function publish(string $eventName, array $payload = []): void
    {
        $this->eventBus->publish($eventName, $payload);
    }
}
