<?php

namespace App\AI\Agents\Core;

use Carbon\Carbon;

class AgentTask
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected string $id;
    protected string $taskType;
    protected string $assignedTo;
    protected array $payload;
    protected string $status;
    protected ?string $priority;
    protected Carbon $createdAt;
    protected ?Carbon $startedAt = null;
    protected ?Carbon $completedAt = null;
    protected ?Carbon $dueAt = null;
    protected ?string $parentTaskId = null;
    protected array $subtasks = [];
    protected array $metadata = [];

    public function __construct(
        string $taskType,
        string $assignedTo,
        array $payload = [],
        ?string $priority = null,
        ?Carbon $dueAt = null
    ) {
        $this->id = uniqid('task_', true);
        $this->taskType = $taskType;
        $this->assignedTo = $assignedTo;
        $this->payload = $payload;
        $this->status = self::STATUS_PENDING;
        $this->priority = $priority;
        $this->createdAt = Carbon::now();
        $this->dueAt = $dueAt;
    }

    public static function make(
        string $taskType,
        string $assignedTo,
        array $payload = [],
        ?string $priority = null
    ): self {
        return new self($taskType, $assignedTo, $payload, $priority);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTaskType(): string
    {
        return $this->taskType;
    }

    public function getAssignedTo(): string
    {
        return $this->assignedTo;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getStartedAt(): ?Carbon
    {
        return $this->startedAt;
    }

    public function getCompletedAt(): ?Carbon
    {
        return $this->completedAt;
    }

    public function getDueAt(): ?Carbon
    {
        return $this->dueAt;
    }

    public function setDueAt(Carbon $dueAt): self
    {
        $this->dueAt = $dueAt;
        return $this;
    }

    public function isOverdue(): bool
    {
        if (!$this->dueAt) {
            return false;
        }
        return Carbon::now()->gt($this->dueAt) && !$this->isCompleted();
    }

    public function getParentTaskId(): ?string
    {
        return $this->parentTaskId;
    }

    public function setParentTaskId(string $parentTaskId): self
    {
        $this->parentTaskId = $parentTaskId;
        return $this;
    }

    public function hasParent(): bool
    {
        return $this->parentTaskId !== null;
    }

    public function getSubtasks(): array
    {
        return $this->subtasks;
    }

    public function addSubtask(self $subtask): self
    {
        $subtask->setParentTaskId($this->id);
        $this->subtasks[] = $subtask;
        return $this;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function start(): self
    {
        $this->status = self::STATUS_IN_PROGRESS;
        $this->startedAt = Carbon::now();
        return $this;
    }

    public function complete(?array $result = null): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completedAt = Carbon::now();
        if ($result) {
            $this->addMetadata('result', $result);
        }
        return $this;
    }

    public function fail(?string $error = null): self
    {
        $this->status = self::STATUS_FAILED;
        $this->completedAt = Carbon::now();
        if ($error) {
            $this->addMetadata('error', $error);
        }
        return $this;
    }

    public function cancel(?string $reason = null): self
    {
        $this->status = self::STATUS_CANCELLED;
        $this->completedAt = Carbon::now();
        if ($reason) {
            $this->addMetadata('cancel_reason', $reason);
        }
        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'task_type' => $this->taskType,
            'assigned_to' => $this->assignedTo,
            'payload' => $this->payload,
            'status' => $this->status,
            'priority' => $this->priority,
            'created_at' => $this->createdAt->toDateTimeString(),
            'started_at' => $this->startedAt?->toDateTimeString(),
            'completed_at' => $this->completedAt?->toDateTimeString(),
            'due_at' => $this->dueAt?->toDateTimeString(),
            'parent_task_id' => $this->parentTaskId,
            'subtasks' => array_map(fn($t) => $t->toArray(), $this->subtasks),
            'metadata' => $this->metadata,
        ];
    }
}
