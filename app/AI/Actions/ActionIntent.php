<?php

namespace App\AI\Actions;

use Carbon\Carbon;

class ActionIntent
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VALIDATING = 'validating';
    public const STATUS_VALID = 'valid';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_EXECUTING = 'executing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_ROLLBACK = 'rollback';

    protected string $intentId;
    protected string $type;
    protected string $target;
    protected array $payload;
    protected string $priority;
    protected string $source;
    protected ?string $sourceId = null;
    protected string $status;
    protected array $validationErrors = [];
    protected ?Carbon $validatedAt = null;
    protected ?Carbon $executedAt = null;
    protected ?Carbon $completedAt = null;
    protected ?array $result = null;
    protected ?array $error = null;
    protected array $metadata;
    protected array $tags;
    protected ?Carbon $dueAt = null;
    protected bool $dryRun = false;
    protected bool $requiresApproval = false;
    protected ?string $approvedBy = null;
    protected ?Carbon $approvedAt = null;
    protected Carbon $createdAt;

    public function __construct(
        string $type,
        string $target,
        array $payload = [],
        string $priority = ActionPriority::MEDIUM,
        string $source = 'ai-system'
    ) {
        $this->intentId = uniqid('intent_', true);
        $this->type = $type;
        $this->target = $target;
        $this->payload = $payload;
        $this->priority = $priority;
        $this->source = $source;
        $this->status = self::STATUS_PENDING;
        $this->metadata = [];
        $this->tags = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(
        string $type,
        string $target,
        array $payload = [],
        string $priority = ActionPriority::MEDIUM,
        string $source = 'ai-system'
    ): self {
        return new self($type, $target, $payload, $priority, $source);
    }

    public function getIntentId(): string
    {
        return $this->intentId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getTarget(): string
    {
        return $this->target;
    }

    public function setTarget(string $target): self
    {
        $this->target = $target;
        return $this;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function setPayload(array $payload): self
    {
        $this->payload = $payload;
        return $this;
    }

    public function get(string $key, $default = null)
    {
        return $this->payload[$key] ?? $default;
    }

    public function set(string $key, $value): self
    {
        $this->payload[$key] = $value;
        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->payload[$key]);
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function isUrgent(): bool
    {
        return ActionPriority::isUrgent($this->priority);
    }

    public function isCritical(): bool
    {
        return ActionPriority::isCritical($this->priority);
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): self
    {
        $this->source = $source;
        return $this;
    }

    public function getSourceId(): ?string
    {
        return $this->sourceId;
    }

    public function setSourceId(string $sourceId): self
    {
        $this->sourceId = $sourceId;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isValidating(): bool
    {
        return $this->status === self::STATUS_VALIDATING;
    }

    public function isValid(): bool
    {
        return $this->status === self::STATUS_VALID;
    }

    public function isInvalid(): bool
    {
        return $this->status === self::STATUS_INVALID;
    }

    public function isExecuting(): bool
    {
        return $this->status === self::STATUS_EXECUTING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isRollback(): bool
    {
        return $this->status === self::STATUS_ROLLBACK;
    }

    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }

    public function setValidationErrors(array $errors): self
    {
        $this->validationErrors = $errors;
        return $this;
    }

    public function addValidationError(string $error): self
    {
        $this->validationErrors[] = $error;
        return $this;
    }

    public function hasValidationErrors(): bool
    {
        return !empty($this->validationErrors);
    }

    public function getValidatedAt(): ?Carbon
    {
        return $this->validatedAt;
    }

    public function markAsValidating(): self
    {
        $this->status = self::STATUS_VALIDATING;
        return $this;
    }

    public function markAsValid(): self
    {
        $this->status = self::STATUS_VALID;
        $this->validatedAt = Carbon::now();
        $this->validationErrors = [];
        return $this;
    }

    public function markAsInvalid(array $errors = []): self
    {
        $this->status = self::STATUS_INVALID;
        $this->validatedAt = Carbon::now();
        $this->validationErrors = $errors;
        return $this;
    }

    public function getExecutedAt(): ?Carbon
    {
        return $this->executedAt;
    }

    public function markAsExecuting(): self
    {
        $this->status = self::STATUS_EXECUTING;
        $this->executedAt = Carbon::now();
        return $this;
    }

    public function getCompletedAt(): ?Carbon
    {
        return $this->completedAt;
    }

    public function markAsCompleted(?array $result = null): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completedAt = Carbon::now();
        if ($result) {
            $this->result = $result;
        }
        return $this;
    }

    public function markAsFailed(?array $error = null): self
    {
        $this->status = self::STATUS_FAILED;
        $this->completedAt = Carbon::now();
        if ($error) {
            $this->error = $error;
        }
        return $this;
    }

    public function markAsCancelled(string $reason = ''): self
    {
        $this->status = self::STATUS_CANCELLED;
        $this->completedAt = Carbon::now();
        if ($reason) {
            $this->error = ['reason' => $reason];
        }
        return $this;
    }

    public function markAsRollback(string $reason = ''): self
    {
        $this->status = self::STATUS_ROLLBACK;
        $this->completedAt = Carbon::now();
        if ($reason) {
            $this->error = ['reason' => $reason];
        }
        return $this;
    }

    public function getResult(): ?array
    {
        return $this->result;
    }

    public function setResult(array $result): self
    {
        $this->result = $result;
        return $this;
    }

    public function getError(): ?array
    {
        return $this->error;
    }

    public function setError(array $error): self
    {
        $this->error = $error;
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

    public function getTags(): array
    {
        return $this->tags;
    }

    public function setTags(array $tags): self
    {
        $this->tags = $tags;
        return $this;
    }

    public function addTag(string $tag): self
    {
        if (!in_array($tag, $this->tags, true)) {
            $this->tags[] = $tag;
        }
        return $this;
    }

    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags, true);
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

    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    public function setDryRun(bool $dryRun = true): self
    {
        $this->dryRun = $dryRun;
        return $this;
    }

    public function requiresApproval(): bool
    {
        return $this->requiresApproval;
    }

    public function setRequiresApproval(bool $requires = true): self
    {
        $this->requiresApproval = $requires;
        return $this;
    }

    public function getApprovedBy(): ?string
    {
        return $this->approvedBy;
    }

    public function getApprovedAt(): ?Carbon
    {
        return $this->approvedAt;
    }

    public function markAsApproved(string $approvedBy): self
    {
        $this->approvedBy = $approvedBy;
        $this->approvedAt = Carbon::now();
        $this->requiresApproval = false;
        return $this;
    }

    public function isApproved(): bool
    {
        return $this->approvedAt !== null;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getDuration(): ?string
    {
        if (!$this->completedAt) {
            return null;
        }
        return $this->createdAt->diffForHumans($this->completedAt);
    }

    public function toArray(): array
    {
        return [
            'intent_id' => $this->intentId,
            'type' => $this->type,
            'target' => $this->target,
            'payload' => $this->payload,
            'priority' => $this->priority,
            'priority_label' => ActionPriority::getLabel($this->priority),
            'source' => $this->source,
            'source_id' => $this->sourceId,
            'status' => $this->status,
            'validation_errors' => $this->validationErrors,
            'validated_at' => $this->validatedAt?->toDateTimeString(),
            'executed_at' => $this->executedAt?->toDateTimeString(),
            'completed_at' => $this->completedAt?->toDateTimeString(),
            'result' => $this->result,
            'error' => $this->error,
            'metadata' => $this->metadata,
            'tags' => $this->tags,
            'due_at' => $this->dueAt?->toDateTimeString(),
            'is_overdue' => $this->isOverdue(),
            'dry_run' => $this->dryRun,
            'requires_approval' => $this->requiresApproval,
            'approved_by' => $this->approvedBy,
            'approved_at' => $this->approvedAt?->toDateTimeString(),
            'is_approved' => $this->isApproved(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【Action Intent】{$this->intentId}\n";
        $text .= "类型: {$this->type}\n";
        $text .= "目标: {$this->target}\n";
        $text .= "优先级: " . ActionPriority::getLabel($this->priority) . " ({$this->priority})\n";
        $text .= "来源: {$this->source}\n";
        $text .= "状态: {$this->status}\n";
        $text .= "创建时间: {$this->createdAt->toDateTimeString()}\n";

        if ($this->dueAt) {
            $text .= "截止时间: {$this->dueAt->toDateTimeString()}\n";
            $text .= "是否逾期: " . ($this->isOverdue() ? '是' : '否') . "\n";
        }

        if ($this->dryRun) {
            $text .= "Dry Run: 是\n";
        }

        if ($this->requiresApproval) {
            $text .= "需要审批: 是\n";
            $text .= "已批准: " . ($this->isApproved() ? '是' : '否') . "\n";
        }

        if (!empty($this->payload)) {
            $text .= "\n---\n";
            $text .= "【Payload】\n";
            foreach ($this->payload as $key => $value) {
                $text .= "  {$key}: " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }

        if (!empty($this->validationErrors)) {
            $text .= "\n---\n";
            $text .= "【验证错误】\n";
            foreach ($this->validationErrors as $error) {
                $text .= "  - {$error}\n";
            }
        }

        if ($this->result) {
            $text .= "\n---\n";
            $text .= "【结果】\n";
            foreach ($this->result as $key => $value) {
                $text .= "  {$key}: " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }

        if ($this->error) {
            $text .= "\n---\n";
            $text .= "【错误】\n";
            foreach ($this->error as $key => $value) {
                $text .= "  {$key}: " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }

        if ($this->completedAt) {
            $text .= "\n---\n";
            $text .= "耗时: " . $this->getDuration() . "\n";
        }

        return $text;
    }
}
