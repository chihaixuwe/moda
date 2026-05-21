<?php

namespace App\AI\Workflow;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WorkflowState
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_CANCELLED = 'cancelled';
    
    protected string $workflowId;
    protected string $status;
    protected array $context;
    protected array $nodeStates;
    protected ?string $currentNodeId;
    protected Carbon $startedAt;
    protected ?Carbon $completedAt;
    protected ?Carbon $lastUpdatedAt;
    protected array $errors;
    protected int $retryCount;
    protected int $maxRetries;
    
    public function __construct(string $workflowId, array $initialContext = [], int $maxRetries = 3)
    {
        $this->workflowId = $workflowId;
        $this->status = self::STATUS_PENDING;
        $this->context = $initialContext;
        $this->nodeStates = [];
        $this->currentNodeId = null;
        $this->startedAt = Carbon::now();
        $this->completedAt = null;
        $this->lastUpdatedAt = Carbon::now();
        $this->errors = [];
        $this->retryCount = 0;
        $this->maxRetries = $maxRetries;
        
        Log::info('[WorkflowState] Initialized', ['workflow_id' => $workflowId]);
    }
    
    public function getWorkflowId(): string
    {
        return $this->workflowId;
    }
    
    public function getStatus(): string
    {
        return $this->status;
    }
    
    public function setStatus(string $status): self
    {
        $this->status = $status;
        $this->lastUpdatedAt = Carbon::now();
        
        if ($status === self::STATUS_COMPLETED || $status === self::STATUS_FAILED || $status === self::STATUS_CANCELLED) {
            $this->completedAt = Carbon::now();
        }
        
        Log::debug('[WorkflowState] Status changed', [
            'workflow_id' => $this->workflowId,
            'status' => $status,
        ]);
        
        return $this;
    }
    
    public function getContext(): array
    {
        return $this->context;
    }
    
    public function setContext(array $context): self
    {
        $this->context = $context;
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function get(string $key, $default = null)
    {
        return $this->context[$key] ?? $default;
    }
    
    public function set(string $key, $value): self
    {
        $this->context[$key] = $value;
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function mergeContext(array $data): self
    {
        $this->context = array_merge($this->context, $data);
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function getNodeState(string $nodeId): ?array
    {
        return $this->nodeStates[$nodeId] ?? null;
    }
    
    public function setNodeState(string $nodeId, array $state): self
    {
        $this->nodeStates[$nodeId] = array_merge([
            'node_id' => $nodeId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $state);
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function getCurrentNodeId(): ?string
    {
        return $this->currentNodeId;
    }
    
    public function setCurrentNodeId(?string $nodeId): self
    {
        $this->currentNodeId = $nodeId;
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function getStartedAt(): Carbon
    {
        return $this->startedAt;
    }
    
    public function getCompletedAt(): ?Carbon
    {
        return $this->completedAt;
    }
    
    public function getLastUpdatedAt(): Carbon
    {
        return $this->lastUpdatedAt;
    }
    
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    public function addError(string $message, array $context = []): self
    {
        $this->errors[] = [
            'message' => $message,
            'context' => $context,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        $this->lastUpdatedAt = Carbon::now();
        
        Log::error('[WorkflowState] Error added', [
            'workflow_id' => $this->workflowId,
            'message' => $message,
        ]);
        
        return $this;
    }
    
    public function getRetryCount(): int
    {
        return $this->retryCount;
    }
    
    public function incrementRetryCount(): self
    {
        $this->retryCount++;
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function setRetryCount(int $count): self
    {
        $this->retryCount = $count;
        $this->lastUpdatedAt = Carbon::now();
        return $this;
    }
    
    public function canRetry(): bool
    {
        return $this->retryCount < $this->maxRetries;
    }
    
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
    
    public function isRunning(): bool
    {
        return $this->status === self::STATUS_RUNNING;
    }
    
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
    
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
    
    public function isPaused(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }
    
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
    
    public function isFinished(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ]);
    }
    
    public function getDuration(): ?int
    {
        if (!$this->completedAt) {
            return null;
        }
        
        return $this->startedAt->diffInSeconds($this->completedAt);
    }
    
    public function toArray(): array
    {
        return [
            'workflow_id' => $this->workflowId,
            'status' => $this->status,
            'context' => $this->context,
            'node_states' => $this->nodeStates,
            'current_node_id' => $this->currentNodeId,
            'started_at' => $this->startedAt->toDateTimeString(),
            'completed_at' => $this->completedAt?->toDateTimeString(),
            'last_updated_at' => $this->lastUpdatedAt->toDateTimeString(),
            'errors' => $this->errors,
            'retry_count' => $this->retryCount,
            'max_retries' => $this->maxRetries,
            'duration_seconds' => $this->getDuration(),
        ];
    }
    
    public static function make(string $workflowId, array $initialContext = [], int $maxRetries = 3): self
    {
        return new self($workflowId, $initialContext, $maxRetries);
    }
}
