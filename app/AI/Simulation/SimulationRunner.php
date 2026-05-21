<?php

namespace App\AI\Simulation;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SimulationRunner
{
    protected string $runId;
    protected array $scenario;
    protected Collection $steps;
    protected array $results;
    protected array $errors;
    protected ?Carbon $startedAt = null;
    protected ?Carbon $endedAt = null;
    protected bool $dryRun = true;
    protected array $metadata;

    public function __construct(array $scenario, bool $dryRun = true)
    {
        $this->runId = uniqid('simrun_', true);
        $this->scenario = $scenario;
        $this->steps = new Collection();
        $this->results = [];
        $this->errors = [];
        $this->dryRun = $dryRun;
        $this->metadata = [];
    }

    public static function make(array $scenario, bool $dryRun = true): self
    {
        return new self($scenario, $dryRun);
    }

    public function getRunId(): string
    {
        return $this->runId;
    }

    public function getScenario(): array
    {
        return $this->scenario;
    }

    public function getScenarioId(): string
    {
        return $this->scenario['id'] ?? 'unknown';
    }

    public function getScenarioName(): string
    {
        return $this->scenario['name'] ?? 'Unknown Scenario';
    }

    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(string $name, string $description, array $data = [], string $status = 'pending'): array
    {
        $step = [
            'step_id' => uniqid('step_', true),
            'name' => $name,
            'description' => $description,
            'data' => $data,
            'status' => $status,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->steps->push($step);

        Log::info("[SimulationRunner] Step: {$name}", [
            'run_id' => $this->runId,
            'scenario_id' => $this->getScenarioId(),
            'step_status' => $status,
        ]);

        return $step;
    }

    public function updateStep(string $stepId, string $status, array $data = []): ?array
    {
        $index = $this->steps->search(fn($s) => ($s['step_id'] ?? '') === $stepId);
        if ($index === false) {
            return null;
        }

        $this->steps[$index]['status'] = $status;
        $this->steps[$index]['data'] = array_merge($this->steps[$index]['data'] ?? [], $data);
        $this->steps[$index]['updated_at'] = Carbon::now()->toDateTimeString();

        Log::info("[SimulationRunner] Step updated: {$this->steps[$index]['name']}", [
            'step_id' => $stepId,
            'status' => $status,
        ]);

        return $this->steps[$index];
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

    public function addResult(string $key, $value): self
    {
        $this->results[$key] = $value;
        return $this;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function addError(string $error, array $context = []): self
    {
        $this->errors[] = [
            'error' => $error,
            'context' => $context,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        Log::error("[SimulationRunner] Error: {$error}", [
            'run_id' => $this->runId,
            'scenario_id' => $this->getScenarioId(),
            'context' => $context,
        ]);

        return $this;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function getStartedAt(): ?Carbon
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?Carbon
    {
        return $this->endedAt;
    }

    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    public function setDryRun(bool $dryRun): self
    {
        $this->dryRun = $dryRun;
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
        $this->startedAt = Carbon::now();
        $this->addStep('START', '开始模拟', ['dry_run' => $this->dryRun], 'in_progress');

        Log::info("[SimulationRunner] Started", [
            'run_id' => $this->runId,
            'scenario_id' => $this->getScenarioId(),
            'scenario_name' => $this->getScenarioName(),
            'dry_run' => $this->dryRun,
        ]);

        return $this;
    }

    public function end(): self
    {
        $this->endedAt = Carbon::now();
        $this->addStep('END', '模拟结束', [], $this->hasErrors() ? 'failed' : 'completed');

        Log::info("[SimulationRunner] Ended", [
            'run_id' => $this->runId,
            'scenario_id' => $this->getScenarioId(),
            'has_errors' => $this->hasErrors(),
            'duration' => $this->getDuration(),
        ]);

        return $this;
    }

    public function getDuration(): ?string
    {
        if (!$this->startedAt) {
            return null;
        }
        $end = $this->endedAt ?? Carbon::now();
        return $this->startedAt->diffForHumans($end);
    }

    public function getDurationSeconds(): ?float
    {
        if (!$this->startedAt) {
            return null;
        }
        $end = $this->endedAt ?? Carbon::now();
        return $this->startedAt->floatDiffInSeconds($end);
    }

    public function getStepCount(): int
    {
        return $this->steps->count();
    }

    public function getSuccessStepCount(): int
    {
        return $this->steps->filter(fn($s) => ($s['status'] ?? '') === 'completed')->count();
    }

    public function getFailedStepCount(): int
    {
        return $this->steps->filter(fn($s) => ($s['status'] ?? '') === 'failed')->count();
    }

    public function isSuccess(): bool
    {
        return !$this->hasErrors() && $this->getFailedStepCount() === 0;
    }

    public function toArray(): array
    {
        return [
            'run_id' => $this->runId,
            'scenario' => $this->scenario,
            'scenario_id' => $this->getScenarioId(),
            'scenario_name' => $this->getScenarioName(),
            'dry_run' => $this->dryRun,
            'step_count' => $this->getStepCount(),
            'success_step_count' => $this->getSuccessStepCount(),
            'failed_step_count' => $this->getFailedStepCount(),
            'steps' => $this->steps->toArray(),
            'results' => $this->results,
            'errors' => $this->errors,
            'has_errors' => $this->hasErrors(),
            'is_success' => $this->isSuccess(),
            'metadata' => $this->metadata,
            'started_at' => $this->startedAt?->toDateTimeString(),
            'ended_at' => $this->endedAt?->toDateTimeString(),
            'duration' => $this->getDuration(),
            'duration_seconds' => $this->getDurationSeconds(),
        ];
    }

    public function toText(): string
    {
        $text = "【Simulation Runner】\n";
        $text .= "运行 ID: {$this->runId}\n";
        $text .= "场景: {$this->getScenarioName()} ({$this->getScenarioId()})\n";
        $text .= "Dry Run: " . ($this->dryRun ? '是' : '否') . "\n";
        $text .= "状态: " . ($this->isSuccess() ? '成功' : '失败') . "\n";
        $text .= "步骤数: {$this->getStepCount()}\n";
        $text .= "成功步骤: {$this->getSuccessStepCount()}\n";
        $text .= "失败步骤: {$this->getFailedStepCount()}\n";
        $text .= "错误数: " . count($this->errors) . "\n";

        if ($this->startedAt) {
            $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        }
        if ($this->endedAt) {
            $text .= "结束时间: {$this->endedAt->toDateTimeString()}\n";
        }
        if ($this->getDuration()) {
            $text .= "耗时: {$this->getDuration()}\n";
        }

        if ($this->steps->count() > 0) {
            $text .= "\n---\n";
            $text .= "【执行步骤】\n";
            foreach ($this->steps as $index => $step) {
                $num = $index + 1;
                $name = $step['name'] ?? 'Unknown';
                $status = $step['status'] ?? 'pending';
                $timestamp = $step['timestamp'] ?? '';
                $text .= "\n  [{$num}] {$name}\n";
                $text .= "      状态: {$status}\n";
                $text .= "      时间: {$timestamp}\n";
            }
        }

        if ($this->hasErrors()) {
            $text .= "\n---\n";
            $text .= "【错误】\n";
            foreach ($this->errors as $index => $error) {
                $text .= "\n  " . ($index + 1) . ". {$error['error']}\n";
            }
        }

        if (!empty($this->results)) {
            $text .= "\n---\n";
            $text .= "【结果】\n";
            foreach ($this->results as $key => $value) {
                $text .= "  {$key}: " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }

        return $text;
    }
}
