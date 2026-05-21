<?php

namespace App\AI\Communication;

class AgentMessage
{
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    protected string $messageId;
    protected string $fromAgent;
    protected string $toAgent;
    protected string $taskType;
    protected array $payload;
    protected string $priority;
    protected string $createdAt;

    public function __construct(string $fromAgent, string $toAgent, string $taskType, array $payload = [], string $priority = self::PRIORITY_MEDIUM)
    {
        $this->messageId = uniqid('agent_msg_', true);
        $this->fromAgent = $fromAgent;
        $this->toAgent = $toAgent;
        $this->taskType = $taskType;
        $this->payload = $payload;
        $this->priority = $priority;
        $this->createdAt = now()->toDateTimeString();
    }

    public static function make(string $fromAgent, string $toAgent, string $taskType, array $payload = [], string $priority = self::PRIORITY_MEDIUM): self
    {
        return new self($fromAgent, $toAgent, $taskType, $payload, $priority);
    }

    public function getMessageId(): string
    {
        return $this->messageId;
    }

    public function getFromAgent(): string
    {
        return $this->fromAgent;
    }

    public function getToAgent(): string
    {
        return $this->toAgent;
    }

    public function getTaskType(): string
    {
        return $this->taskType;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'from_agent' => $this->fromAgent,
            'to_agent' => $this->toAgent,
            'task_type' => $this->taskType,
            'payload' => $this->payload,
            'priority' => $this->priority,
            'created_at' => $this->createdAt,
        ];
    }
}
