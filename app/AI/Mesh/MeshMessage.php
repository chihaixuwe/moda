<?php

namespace App\AI\Mesh;

use Carbon\Carbon;

class MeshMessage
{
    protected string $messageId;
    protected string $from;
    protected string $to;
    protected string $taskType;
    protected array $payload;
    protected array $metadata;
    protected Carbon $sentAt;
    protected string $status;

    public function __construct(string $from, string $to, string $taskType, array $payload = [], array $metadata = [])
    {
        $this->messageId = uniqid('mesh_message_', true);
        $this->from = $from;
        $this->to = $to;
        $this->taskType = $taskType;
        $this->payload = $payload;
        $this->metadata = $metadata;
        $this->sentAt = Carbon::now();
        $this->status = 'pending';
    }

    public static function make(string $from, string $to, string $taskType, array $payload = [], array $metadata = []): self
    {
        return new self($from, $to, $taskType, $payload, $metadata);
    }

    public static function broadcast(string $from, string $taskType, array $payload = [], array $metadata = []): self
    {
        return new self($from, '*', $taskType, $payload, $metadata);
    }

    public function getId(): string
    {
        return $this->messageId;
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function getTo(): string
    {
        return $this->to;
    }

    public function getTaskType(): string
    {
        return $this->taskType;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getSentAt(): Carbon
    {
        return $this->sentAt;
    }

    public function markAsReceived(): void
    {
        $this->status = 'received';
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'from' => $this->from,
            'to' => $this->to,
            'task_type' => $this->taskType,
            'payload' => $this->payload,
            'metadata' => $this->metadata,
            'sent_at' => $this->sentAt->toDateTimeString(),
            'status' => $this->status,
        ];
    }
}
