<?php

namespace App\AI\EventBus;

use Carbon\Carbon;

abstract class AIEvent
{
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_CRITICAL = 'critical';

    protected string $eventName;
    protected string $priority;
    protected array $payload;
    protected ?int $tenantId;
    protected Carbon $occurredAt;
    protected string $uuid;

    public function __construct(
        string $eventName,
        array $payload = [],
        ?int $tenantId = null,
        string $priority = self::PRIORITY_MEDIUM
    ) {
        $this->eventName = $eventName;
        $this->payload = $payload;
        $this->tenantId = $tenantId;
        $this->priority = $priority;
        $this->occurredAt = Carbon::now();
        $this->uuid = uniqid('evt_', true);
    }

    public function getName(): string
    {
        return $this->eventName;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function getOccurredAt(): Carbon
    {
        return $this->occurredAt;
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function get(string $key, $default = null)
    {
        return $this->payload[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->payload[$key]);
    }

    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'event_name' => $this->eventName,
            'priority' => $this->priority,
            'payload' => $this->payload,
            'tenant_id' => $this->tenantId,
            'occurred_at' => $this->occurredAt->toDateTimeString(),
        ];
    }

    public function getPriorityWeight(): int
    {
        return match ($this->priority) {
            self::PRIORITY_CRITICAL => 4,
            self::PRIORITY_HIGH => 3,
            self::PRIORITY_MEDIUM => 2,
            self::PRIORITY_LOW => 1,
            default => 0,
        };
    }

    public function isCritical(): bool
    {
        return $this->priority === self::PRIORITY_CRITICAL;
    }

    public function isHigh(): bool
    {
        return $this->priority === self::PRIORITY_HIGH;
    }
}
