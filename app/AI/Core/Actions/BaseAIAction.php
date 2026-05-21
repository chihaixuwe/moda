<?php

namespace App\AI\Core\Actions;

use App\AI\Core\DecisionEngine\DecisionContext;
use App\Models\AIAction;
use Carbon\Carbon;

abstract class BaseAIAction
{
    protected ?int $tenantId;
    protected ?DecisionContext $decision;
    protected array $result;
    protected bool $executed = false;

    public function __construct(?int $tenantId = null, ?DecisionContext $decision = null)
    {
        $this->tenantId = $tenantId;
        $this->decision = $decision;
        $this->result = [];
    }

    abstract public function execute(): array;

    abstract public function canExecute(): bool;

    public function run(): array
    {
        if (!$this->canExecute()) {
            return $this->fail('Action not allowed to execute');
        }

        try {
            $this->result = $this->execute();
            $this->executed = true;
            $this->logAction('success');
            return $this->success($this->result);
        } catch (\Exception $e) {
            $this->logAction('failed', $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    protected function success(array $data = []): array
    {
        return [
            'success' => true,
            'data' => $data,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function fail(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function logAction(string $status, ?string $error = null): void
    {
        AIAction::create([
            'tenant_id' => $this->tenantId,
            'action_type' => static::class,
            'reference_type' => $this->decision?->getReferenceType(),
            'reference_id' => $this->decision?->getReferenceId(),
            'details' => [
                'decision' => $this->decision?->toArray(),
                'result' => $this->result,
                'error' => $error,
            ],
            'status' => $status,
        ]);
    }

    public function setDecision(DecisionContext $decision): self
    {
        $this->decision = $decision;
        return $this;
    }

    public function getDecision(): ?DecisionContext
    {
        return $this->decision;
    }

    public function isExecuted(): bool
    {
        return $this->executed;
    }
}
