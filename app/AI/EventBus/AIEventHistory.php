<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AIEventHistory
{
    protected ?int $tenantId;
    protected array $events;
    protected int $maxHistorySize;

    public function __construct(?int $tenantId = null, int $maxHistorySize = 1000)
    {
        $this->tenantId = $tenantId;
        $this->maxHistorySize = $maxHistorySize;
        $this->events = $this->loadHistory();
    }

    public static function make(?int $tenantId = null, int $maxHistorySize = 1000): self
    {
        return new self($tenantId, $maxHistorySize);
    }

    protected function loadHistory(): array
    {
        $cacheKey = "ai_event_history_{$this->tenantId}";
        return Cache::get($cacheKey, []);
    }

    protected function saveHistory(): void
    {
        $cacheKey = "ai_event_history_{$this->tenantId}";
        Cache::put($cacheKey, $this->events, 86400 * 7);
    }

    public function record(AIEvent $event): void
    {
        $this->events[] = [
            'uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'priority' => $event->getPriority(),
            'payload' => $event->getPayload(),
            'occurred_at' => $event->getOccurredAt()->toDateTimeString(),
        ];

        if (count($this->events) > $this->maxHistorySize) {
            $this->events = array_slice($this->events, -$this->maxHistorySize);
        }

        $this->saveHistory();
    }

    public function getRecent(int $limit = 50): array
    {
        return array_slice($this->events, -$limit);
    }

    public function getByPriority(string $priority, int $limit = 50): array
    {
        $filtered = array_filter($this->events, fn($e) => ($e['priority'] ?? '') === $priority);
        return array_slice($filtered, -$limit);
    }

    public function getByName(string $eventName, int $limit = 50): array
    {
        $filtered = array_filter($this->events, fn($e) => ($e['event_name'] ?? '') === $eventName);
        return array_slice($filtered, -$limit);
    }

    public function getByTimeRange(Carbon $from, Carbon $to): array
    {
        return array_filter($this->events, function ($e) use ($from, $to) {
            $occurredAt = Carbon::parse($e['occurred_at'] ?? now());
            return $occurredAt->between($from, $to);
        });
    }

    public function count(): int
    {
        return count($this->events);
    }

    public function getStats(): array
    {
        $stats = [
            'total' => count($this->events),
            'by_priority' => [
                AIEvent::PRIORITY_CRITICAL => 0,
                AIEvent::PRIORITY_HIGH => 0,
                AIEvent::PRIORITY_MEDIUM => 0,
                AIEvent::PRIORITY_LOW => 0,
            ],
            'by_name' => [],
            'last_hour' => 0,
            'last_24h' => 0,
            'last_7d' => 0,
        ];

        $now = Carbon::now();
        $oneHourAgo = $now->copy()->subHour();
        $oneDayAgo = $now->copy()->subDay();
        $oneWeekAgo = $now->copy()->subWeek();

        foreach ($this->events as $event) {
            $priority = $event['priority'] ?? AIEvent::PRIORITY_MEDIUM;
            if (isset($stats['by_priority'][$priority])) {
                $stats['by_priority'][$priority]++;
            }

            $eventName = $event['event_name'] ?? 'unknown';
            if (!isset($stats['by_name'][$eventName])) {
                $stats['by_name'][$eventName] = 0;
            }
            $stats['by_name'][$eventName]++;

            $occurredAt = Carbon::parse($event['occurred_at'] ?? $now);

            if ($occurredAt->gte($oneHourAgo)) {
                $stats['last_hour']++;
            }

            if ($occurredAt->gte($oneDayAgo)) {
                $stats['last_24h']++;
            }

            if ($occurredAt->gte($oneWeekAgo)) {
                $stats['last_7d']++;
            }
        }

        return $stats;
    }

    public function clear(): void
    {
        $this->events = [];
        $this->saveHistory();
    }

    public function toArray(): array
    {
        return [
            'count' => $this->count(),
            'stats' => $this->getStats(),
            'recent_events' => $this->getRecent(20),
        ];
    }
}
