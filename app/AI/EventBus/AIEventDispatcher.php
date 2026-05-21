<?php

namespace App\AI\EventBus;

use Illuminate\Support\Facades\Log;

class AIEventDispatcher
{
    protected ?int $tenantId;
    protected array $listeners;
    protected AIEventHistory $history;

    public function __construct(?int $tenantId = null, ?AIEventHistory $history = null)
    {
        $this->tenantId = $tenantId;
        $this->listeners = [];
        $this->history = $history ?? AIEventHistory::make($tenantId);
    }

    public static function make(?int $tenantId = null, ?AIEventHistory $history = null): self
    {
        return new self($tenantId, $history);
    }

    public function dispatch(AIEvent $event): array
    {
        $eventName = $event->getName();
        $results = [];

        Log::channel('ai_events')->info("Dispatching AI Event", [
            'uuid' => $event->getUuid(),
            'event' => $eventName,
            'priority' => $event->getPriority(),
            'tenant_id' => $event->getTenantId(),
        ]);

        $this->history->record($event);

        if (!isset($this->listeners[$eventName])) {
            return [
                'event' => $eventName,
                'uuid' => $event->getUuid(),
                'listeners_count' => 0,
                'results' => [],
            ];
        }

        $listeners = $this->listeners[$eventName];

        usort($listeners, function ($a, $b) {
            return ($b['priority'] ?? 0) - ($a['priority'] ?? 0);
        });

        foreach ($listeners as $listener) {
            try {
                $callback = $listener['callback'];
                $result = $callback($event);

                $results[] = [
                    'listener' => $listener['name'] ?? 'anonymous',
                    'success' => true,
                    'result' => $result,
                ];
            } catch (\Exception $e) {
                Log::channel('ai_events')->error("Event Listener Failed", [
                    'event' => $eventName,
                    'listener' => $listener['name'] ?? 'anonymous',
                    'error' => $e->getMessage(),
                ]);

                $results[] = [
                    'listener' => $listener['name'] ?? 'anonymous',
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'event' => $eventName,
            'uuid' => $event->getUuid(),
            'listeners_count' => count($listeners),
            'results' => $results,
        ];
    }

    public function addListener(
        string $eventName,
        callable $callback,
        string $name = 'anonymous',
        int $priority = 0
    ): self {
        if (!isset($this->listeners[$eventName])) {
            $this->listeners[$eventName] = [];
        }

        $this->listeners[$eventName][] = [
            'callback' => $callback,
            'name' => $name,
            'priority' => $priority,
        ];

        return $this;
    }

    public function removeListener(string $eventName, string $name): self
    {
        if (!isset($this->listeners[$eventName])) {
            return $this;
        }

        $this->listeners[$eventName] = array_filter(
            $this->listeners[$eventName],
            fn($l) => ($l['name'] ?? '') !== $name
        );

        return $this;
    }

    public function getListeners(string $eventName): array
    {
        return $this->listeners[$eventName] ?? [];
    }

    public function getAllListeners(): array
    {
        return $this->listeners;
    }

    public function clearListeners(): self
    {
        $this->listeners = [];
        return $this;
    }
}
