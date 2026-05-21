<?php

namespace App\AI\Actions;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class ActionPlan
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_READY = 'ready';
    public const STATUS_EXECUTING = 'executing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected string $planId;
    protected string $name;
    protected string $description;
    protected string $status;
    protected Collection $steps;
    protected ?int $currentStepIndex = null;
    protected ?ActionIntent $currentStep = null;
    protected array $results;
    protected ?string $source = null;
    protected ?string $sourceId = null;
    protected array $metadata;
    protected ?Carbon $startedAt = null;
    protected ?Carbon $completedAt = null;
    protected Carbon $createdAt;

    public function __construct(string $name, string $description = '')
    {
        $this->planId = uniqid('plan_', true);
        $this->name = $name;
        $this->description = $description;
        $this->status = self::STATUS_DRAFT;
        $this->steps = new Collection();
        $this->results = [];
        $this->metadata = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(string $name, string $description = ''): self
    {
        return new self($name, $description);
    }

    public function getPlanId(): string
    {
        return $this->planId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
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

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function isExecuting(): bool
    {
        return $this->status === self::STATUS_EXECUTING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPartial(): bool
    {
        return $this->status === self::STATUS_PARTIAL;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function markAsReady(): self
    {
        $this->status = self::STATUS_READY;
        return $this;
    }

    public function markAsExecuting(): self
    {
        $this->status = self::STATUS_EXECUTING;
        $this->startedAt = Carbon::now();
        return $this;
    }

    public function markAsCompleted(): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completedAt = Carbon::now();
        return $this;
    }

    public function markAsPartial(): self
    {
        $this->status = self::STATUS_PARTIAL;
        $this->completedAt = Carbon::now();
        return $this;
    }

    public function markAsFailed(): self
    {
        $this->status = self::STATUS_FAILED;
        $this->completedAt = Carbon::now();
        return $this;
    }

    public function markAsCancelled(): self
    {
        $this->status = self::STATUS_CANCELLED;
        $this->completedAt = Carbon::now();
        return $this;
    }

    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(ActionIntent $step): self
    {
        $this->steps->push($step);
        return $this;
    }

    public function addSteps(array $steps): self
    {
        foreach ($steps as $step) {
            if ($step instanceof ActionIntent) {
                $this->addStep($step);
            }
        }
        return $this;
    }

    public function getStep(int $index): ?ActionIntent
    {
        return $this->steps->get($index);
    }

    public function getStepCount(): int
    {
        return $this->steps->count();
    }

    public function getCurrentStepIndex(): ?int
    {
        return $this->currentStepIndex;
    }

    public function getCurrentStep(): ?ActionIntent
    {
        return $this->currentStep;
    }

    public function setCurrentStep(int $index): self
    {
        $this->currentStepIndex = $index;
        $this->currentStep = $this->getStep($index);
        return $this;
    }

    public function nextStep(): ?ActionIntent
    {
        if ($this->currentStepIndex === null) {
            $nextIndex = 0;
        } else {
            $nextIndex = $this->currentStepIndex + 1;
        }

        if ($nextIndex < $this->getStepCount()) {
            $this->setCurrentStep($nextIndex);
            return $this->currentStep;
        }

        return null;
    }

    public function hasMoreSteps(): bool
    {
        if ($this->currentStepIndex === null) {
            return $this->getStepCount() > 0;
        }
        return $this->currentStepIndex < ($this->getStepCount() - 1);
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function setResults(array $results): self
    {
        $this->results = $results;
        return $this;
    }

    public function addResult(int $stepIndex, array $result): self
    {
        $this->results[$stepIndex] = $result;
        return $this;
    }

    public function getSource(): ?string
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

    public function getStartedAt(): ?Carbon
    {
        return $this->startedAt;
    }

    public function getCompletedAt(): ?Carbon
    {
        return $this->completedAt;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getDuration(): ?string
    {
        if (!$this->completedAt || !$this->startedAt) {
            return null;
        }
        return $this->startedAt->diffForHumans($this->completedAt);
    }

    public function toArray(): array
    {
        return [
            'plan_id' => $this->planId,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'step_count' => $this->getStepCount(),
            'steps' => $this->steps->map(fn($s) => $s->toArray())->toArray(),
            'current_step_index' => $this->currentStepIndex,
            'results' => $this->results,
            'source' => $this->source,
            'source_id' => $this->sourceId,
            'metadata' => $this->metadata,
            'started_at' => $this->startedAt?->toDateTimeString(),
            'completed_at' => $this->completedAt?->toDateTimeString(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【Action Plan】{$this->planId}\n";
        $text .= "名称: {$this->name}\n";
        if ($this->description) {
            $text .= "描述: {$this->description}\n";
        }
        $text .= "状态: {$this->status}\n";
        $text .= "步骤数: {$this->getStepCount()}\n";
        $text .= "创建时间: {$this->createdAt->toDateTimeString()}\n";

        if ($this->startedAt) {
            $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        }
        if ($this->completedAt) {
            $text .= "完成时间: {$this->completedAt->toDateTimeString()}\n";
        }
        if ($this->getDuration()) {
            $text .= "耗时: {$this->getDuration()}\n";
        }

        if ($this->getStepCount() > 0) {
            $text .= "\n---\n";
            $text .= "【执行步骤】\n";
            foreach ($this->steps as $index => $step) {
                $stepNum = $index + 1;
                $prefix = '';
                if ($this->currentStepIndex === $index) {
                    $prefix = '▶ ';
                }
                $text .= "\n  {$prefix}[Step {$stepNum}] {$step->getType()} → {$step->getTarget()}\n";
                if (!$step->isPending()) {
                    $text .= "      状态: {$step->getStatus()}\n";
                }
            }
        }

        return $text;
    }
}
