<?php

namespace App\AI\Agents\Core;

use Carbon\Carbon;

class AgentResponse
{
    public const STATUS_SUCCESS = 'success';
    public const STATUS_ERROR = 'error';
    public const STATUS_PARTIAL = 'partial';

    protected string $taskId;
    protected string $agentId;
    protected string $status;
    protected ?array $data = null;
    protected ?string $message = null;
    protected ?array $errors = null;
    protected Carbon $generatedAt;
    protected float $executionTime = 0;
    protected array $metadata = [];

    public function __construct(
        string $taskId,
        string $agentId,
        string $status,
        ?array $data = null,
        ?string $message = null,
        ?array $errors = null
    ) {
        $this->taskId = $taskId;
        $this->agentId = $agentId;
        $this->status = $status;
        $this->data = $data;
        $this->message = $message;
        $this->errors = $errors;
        $this->generatedAt = Carbon::now();
    }

    public static function success(
        string $taskId,
        string $agentId,
        ?array $data = null,
        ?string $message = 'Task completed successfully'
    ): self {
        return new self($taskId, $agentId, self::STATUS_SUCCESS, $data, $message);
    }

    public static function error(
        string $taskId,
        string $agentId,
        ?string $message = 'Task failed',
        ?array $errors = null
    ): self {
        return new self($taskId, $agentId, self::STATUS_ERROR, null, $message, $errors);
    }

    public static function partial(
        string $taskId,
        string $agentId,
        ?array $data = null,
        ?string $message = 'Task partially completed',
        ?array $errors = null
    ): self {
        return new self($taskId, $agentId, self::STATUS_PARTIAL, $data, $message, $errors);
    }

    public function getTaskId(): string
    {
        return $this->taskId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSuccess(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function isError(): bool
    {
        return $this->status === self::STATUS_ERROR;
    }

    public function isPartial(): bool
    {
        return $this->status === self::STATUS_PARTIAL;
    }

    public function getData(): ?array
    {
        return $this->data;
    }

    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getErrors(): ?array
    {
        return $this->errors;
    }

    public function getFirstError(): ?string
    {
        if (empty($this->errors)) {
            return null;
        }
        return $this->errors[0] ?? null;
    }

    public function getGeneratedAt(): Carbon
    {
        return $this->generatedAt;
    }

    public function getExecutionTime(): float
    {
        return $this->executionTime;
    }

    public function setExecutionTime(float $seconds): self
    {
        $this->executionTime = $seconds;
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

    public function toArray(): array
    {
        return [
            'task_id' => $this->taskId,
            'agent_id' => $this->agentId,
            'status' => $this->status,
            'data' => $this->data,
            'message' => $this->message,
            'errors' => $this->errors,
            'generated_at' => $this->generatedAt->toDateTimeString(),
            'execution_time' => $this->executionTime,
            'metadata' => $this->metadata,
        ];
    }
}
