<?php

namespace App\AI\Agents\Core;

use Carbon\Carbon;

class AgentMessage
{
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    protected string $id;
    protected string $fromAgent;
    protected string $toAgent;
    protected string $taskType;
    protected array $payload;
    protected string $priority;
    protected Carbon $sentAt;
    protected ?Carbon $receivedAt = null;
    protected ?string $correlationId = null;

    public function __construct(
        string $fromAgent,
        string $toAgent,
        string $taskType,
        array $payload = [],
        string $priority = self::PRIORITY_MEDIUM,
        ?string $correlationId = null
    ) {
        $this->id = uniqid('msg_', true);
        $this->fromAgent = $fromAgent;
        $this->toAgent = $toAgent;
        $this->taskType = $taskType;
        $this->payload = $payload;
        $this->priority = $priority;
        $this->sentAt = Carbon::now();
        $this->correlationId = $correlationId;
    }

    public static function make(
        string $fromAgent,
        string $toAgent,
        string $taskType,
        array $payload = [],
        string $priority = self::PRIORITY_MEDIUM
    ): self {
        return new self($fromAgent, $toAgent, $taskType, $payload, $priority);
    }

    public static function broadcast(
        string $fromAgent,
        string $taskType,
        array $payload = [],
        string $priority = self::PRIORITY_MEDIUM
    ): self {
        return new self($fromAgent, '*', $taskType, $payload, $priority);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getFromAgent(): string
    {
        return $this->fromAgent;
    }

    public function getToAgent(): string
    {
        return $this->toAgent;
    }

    public function isBroadcast(): bool
    {
        return $this->toAgent === '*';
    }

    public function getTaskType(): string
    {
        return $this->taskType;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function get(string $key, $default = null)
    {
        return $this->payload[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->payload[$key]);
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function getPriorityWeight(): int
    {
        return match ($this->priority) {
            self::PRIORITY_URGENT => 4,
            self::PRIORITY_HIGH => 3,
            self::PRIORITY_MEDIUM => 2,
            self::PRIORITY_LOW => 1,
            default => 0,
        };
    }

    public function isUrgent(): bool
    {
        return $this->priority === self::PRIORITY_URGENT;
    }

    public function getSentAt(): Carbon
    {
        return $this->sentAt;
    }

    public function getReceivedAt(): ?Carbon
    {
        return $this->receivedAt;
    }

    public function markAsReceived(): self
    {
        $this->receivedAt = Carbon::now();
        return $this;
    }

    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function setCorrelationId(string $correlationId): self
    {
        $this->correlationId = $correlationId;
        return $this;
    }

    public function reply(array $payload, string $priority = self::PRIORITY_MEDIUM): self
    {
        return new self(
            $this->toAgent,
            $this->fromAgent,
            $this->taskType . '.reply',
            $payload,
            $priority,
            $this->id
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'from_agent' => $this->fromAgent,
            'to_agent' => $this->toAgent,
            'task_type' => $this->taskType,
            'payload' => $this->payload,
            'priority' => $this->priority,
            'sent_at' => $this->sentAt->toDateTimeString(),
            'received_at' => $this->receivedAt?->toDateTimeString(),
            'correlation_id' => $this->correlationId,
        ];
    }
}
