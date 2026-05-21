<?php

namespace App\AI\Actions;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActionExecutor
{
    public const MODE_SEQUENTIAL = 'sequential';
    public const MODE_PARALLEL = 'parallel';

    protected string $mode;
    protected int $maxRetries;
    protected int $retryDelay;
    protected array $handlers;
    protected array $executionLog;
    protected array $results;
    protected array $errors;

    public function __construct(
        string $mode = self::MODE_SEQUENTIAL,
        int $maxRetries = 3,
        int $retryDelay = 1000
    ) {
        $this->mode = $mode;
        $this->maxRetries = $maxRetries;
        $this->retryDelay = $retryDelay;
        $this->handlers = [];
        $this->executionLog = [];
        $this->results = [];
        $this->errors = [];
    }

    public static function make(
        string $mode = self::MODE_SEQUENTIAL,
        int $maxRetries = 3,
        int $retryDelay = 1000
    ): self {
        return new self($mode, $maxRetries, $retryDelay);
    }

    public function sequential(): self
    {
        $this->mode = self::MODE_SEQUENTIAL;
        return $this;
    }

    public function parallel(): self
    {
        $this->mode = self::MODE_PARALLEL;
        return $this;
    }

    public function setMaxRetries(int $maxRetries): self
    {
        $this->maxRetries = $maxRetries;
        return $this;
    }

    public function setRetryDelay(int $retryDelay): self
    {
        $this->retryDelay = $retryDelay;
        return $this;
    }

    public function registerHandler(string $type, BaseActionHandler $handler): self
    {
        $this->handlers[$type] = $handler;
        return $this;
    }

    public function getHandler(string $type): ?BaseActionHandler
    {
        return $this->handlers[$type] ?? null;
    }

    public function hasHandler(string $type): bool
    {
        return isset($this->handlers[$type]);
    }

    public function executeIntent(ActionIntent $intent): array
    {
        $startTime = microtime(true);
        $this->log('info', "Executing intent: {$intent->getIntentId()}", [
            'type' => $intent->getType(),
            'target' => $intent->getTarget(),
            'dry_run' => $intent->isDryRun(),
        ]);

        try {
            if ($intent->isDryRun()) {
                return $this->executeDryRun($intent);
            }

            if ($intent->requiresApproval() && !$intent->isApproved()) {
                $this->log('warning', "Intent requires approval, skipping execution", [
                    'intent_id' => $intent->getIntentId(),
                ]);
                return [
                    'success' => false,
                    'skipped' => true,
                    'reason' => 'Requires approval',
                    'intent' => $intent,
                ];
            }

            $intent->markAsExecuting();

            $result = $this->executeWithRetry($intent);

            $executionTime = round(microtime(true) - $startTime, 4);

            if ($result['success']) {
                $intent->markAsCompleted($result['data'] ?? []);
                $this->log('info', "Intent executed successfully", [
                    'intent_id' => $intent->getIntentId(),
                    'execution_time' => $executionTime,
                ]);
            } else {
                $intent->markAsFailed($result['error'] ?? []);
                $this->log('error', "Intent execution failed", [
                    'intent_id' => $intent->getIntentId(),
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }

            return [
                'success' => $result['success'],
                'data' => $result['data'] ?? null,
                'error' => $result['error'] ?? null,
                'execution_time' => $executionTime,
                'intent' => $intent,
            ];

        } catch (Throwable $e) {
            $this->log('critical', "Fatal error executing intent", [
                'intent_id' => $intent->getIntentId(),
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $intent->markAsFailed(['exception' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'exception' => $e,
                'intent' => $intent,
            ];
        }
    }

    public function executePlan(ActionPlan $plan): array
    {
        $startTime = microtime(true);
        $this->log('info', "Executing plan: {$plan->getPlanId()}", [
            'name' => $plan->getName(),
            'step_count' => $plan->getStepCount(),
            'mode' => $this->mode,
        ]);

        $plan->markAsExecuting();

        $stepResults = [];
        $allSuccess = true;

        try {
            if ($this->mode === self::MODE_SEQUENTIAL) {
                $stepResults = $this->executeSequential($plan);
            } else {
                $stepResults = $this->executeParallel($plan);
            }

            foreach ($stepResults as $result) {
                if (!$result['success']) {
                    $allSuccess = false;
                    break;
                }
            }

            $executionTime = round(microtime(true) - $startTime, 4);

            if ($allSuccess) {
                $plan->markAsCompleted();
                $this->log('info', "Plan executed successfully", [
                    'plan_id' => $plan->getPlanId(),
                    'execution_time' => $executionTime,
                ]);
            } else {
                $plan->markAsFailed();
                $this->log('warning', "Plan completed with failures", [
                    'plan_id' => $plan->getPlanId(),
                ]);

                $this->triggerRollback($plan, $stepResults);
            }

            return [
                'success' => $allSuccess,
                'step_results' => $stepResults,
                'execution_time' => $executionTime,
                'plan' => $plan,
            ];

        } catch (Throwable $e) {
            $this->log('critical', "Fatal error executing plan", [
                'plan_id' => $plan->getPlanId(),
                'exception' => $e->getMessage(),
            ]);

            $plan->markAsFailed();
            $this->triggerRollback($plan, $stepResults);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'exception' => $e,
                'plan' => $plan,
            ];
        }
    }

    protected function executeSequential(ActionPlan $plan): array
    {
        $results = [];

        foreach ($plan->getSteps() as $index => $step) {
            $plan->setCurrentStep($index);
            $this->log('info', "Executing step " . ($index + 1) . "/" . $plan->getStepCount(), [
                'step_type' => $step->getType(),
            ]);

            $result = $this->executeIntent($step);
            $results[$index] = $result;

            if (!$result['success']) {
                $this->log('error', "Step failed, stopping execution", [
                    'step_index' => $index,
                ]);
                break;
            }
        }

        return $results;
    }

    protected function executeParallel(ActionPlan $plan): array
    {
        $results = [];
        $promises = [];

        foreach ($plan->getSteps() as $index => $step) {
            $this->log('info', "Queuing step " . ($index + 1) . " for parallel execution", [
                'step_type' => $step->getType(),
            ]);
            $results[$index] = $this->executeIntent($step);
        }

        return $results;
    }

    protected function executeWithRetry(ActionIntent $intent): array
    {
        $lastError = null;
        $handler = $this->getHandler($intent->getType());

        if (!$handler) {
            $this->log('warning', "No handler registered for type: {$intent->getType()}", [
                'intent_id' => $intent->getIntentId(),
            ]);
            return [
                'success' => false,
                'error' => "No handler registered for type: {$intent->getType()}",
            ];
        }

        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $this->log('info', "Execution attempt {$attempt}/{$this->maxRetries}", [
                    'intent_id' => $intent->getIntentId(),
                ]);

                $result = $handler->handle($intent);

                $this->log('info', "Handler executed successfully", [
                    'intent_id' => $intent->getIntentId(),
                    'attempt' => $attempt,
                ]);

                return [
                    'success' => true,
                    'data' => $result,
                ];

            } catch (Throwable $e) {
                $lastError = $e;
                $this->log('warning', "Execution failed (attempt {$attempt}/{$this->maxRetries})", [
                    'intent_id' => $intent->getIntentId(),
                    'error' => $e->getMessage(),
                    'attempt' => $attempt,
                ]);

                if ($attempt < $this->maxRetries) {
                    usleep($this->retryDelay * 1000);
                }
            }
        }

        return [
            'success' => false,
            'error' => $lastError?->getMessage() ?? 'Unknown error',
            'exception' => $lastError,
        ];
    }

    protected function executeDryRun(ActionIntent $intent): array
    {
        $this->log('info', "Dry run mode - simulating execution", [
            'intent_id' => $intent->getIntentId(),
            'type' => $intent->getType(),
        ]);

        $handler = $this->getHandler($intent->getType());

        if ($handler && method_exists($handler, 'dryRun')) {
            $result = $handler->dryRun($intent);
        } else {
            $result = [
                'simulated' => true,
                'type' => $intent->getType(),
                'target' => $intent->getTarget(),
                'payload' => $intent->getPayload(),
            ];
        }

        return [
            'success' => true,
            'dry_run' => true,
            'data' => $result,
            'intent' => $intent,
        ];
    }

    protected function triggerRollback(ActionPlan $plan, array $stepResults): void
    {
        $this->log('warning', "Triggering rollback for failed plan", [
            'plan_id' => $plan->getPlanId(),
        ]);

        foreach (array_reverse($stepResults, true) as $index => $result) {
            if (isset($result['intent']) && $result['intent'] instanceof ActionIntent) {
                $intent = $result['intent'];
                $intent->markAsRollback('Plan failed, rolling back');

                $handler = $this->getHandler($intent->getType());
                if ($handler && method_exists($handler, 'rollback')) {
                    try {
                        $this->log('info', "Rolling back step {$index}", [
                            'intent_id' => $intent->getIntentId(),
                        ]);
                        $handler->rollback($intent);
                    } catch (Throwable $e) {
                        $this->log('error', "Rollback failed for step {$index}", [
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        }
    }

    protected function log(string $level, string $message, array $context = []): void
    {
        $this->executionLog[] = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'level' => $level,
            'message' => $message,
            'context' => $context,
        ];

        Log::log($level, "[ActionExecutor] {$message}", $context);
    }

    public function getExecutionLog(): array
    {
        return $this->executionLog;
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function clearLog(): self
    {
        $this->executionLog = [];
        return $this;
    }

    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'max_retries' => $this->maxRetries,
            'retry_delay_ms' => $this->retryDelay,
            'registered_handlers' => array_keys($this->handlers),
            'execution_log_count' => count($this->executionLog),
            'execution_log' => $this->executionLog,
        ];
    }
}
