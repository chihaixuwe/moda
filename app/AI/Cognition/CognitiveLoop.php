<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CognitiveLoop
{
    protected string $loopId;

    protected CognitiveKernel $kernel;

    protected array $loopConfig;

    protected array $cycleHistory;

    protected bool $isRunning;

    protected int $cycleCount;

    public const LOOP_MODE_CONTINUOUS = 'continuous';
    public const LOOP_MODE_BATCH = 'batch';
    public const LOOP_MODE_EVENT_DRIVEN = 'event_driven';

    public const CYCLE_PRIORITY_CRITICAL = 0;
    public const CYCLE_PRIORITY_HIGH = 1;
    public const CYCLE_PRIORITY_NORMAL = 2;
    public const CYCLE_PRIORITY_LOW = 3;

    public function __construct(CognitiveKernel $kernel = null)
    {
        $this->loopId = uniqid('cognitive_loop_', true);
        $this->kernel = $kernel ?? CognitiveKernel::make();
        $this->loopConfig = $this->initializeLoopConfig();
        $this->cycleHistory = [];
        $this->isRunning = false;
        $this->cycleCount = 0;

        Log::info('[CognitiveLoop] Cognitive Loop initialized', [
            'loop_id' => $this->loopId,
        ]);
    }

    public static function make(CognitiveKernel $kernel = null): self
    {
        return new self($kernel);
    }

    protected function initializeLoopConfig(): array
    {
        return [
            'mode' => self::LOOP_MODE_EVENT_DRIVEN,
            'max_cycles_per_minute' => 60,
            'cycle_timeout_ms' => 5000,
            'max_history_size' => 1000,
            'auto_boot_kernel' => true,
            'enable_reflection' => true,
            'enable_learning' => true,
        ];
    }

    public function start(): array
    {
        Log::info('[CognitiveLoop] Starting cognitive loop', [
            'loop_id' => $this->loopId,
            'mode' => $this->loopConfig['mode'],
        ]);

        $startResult = [
            'loop_id' => $this->loopId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'started' => false,
            'boot_result' => null,
        ];

        if ($this->loopConfig['auto_boot_kernel']) {
            $startResult['boot_result'] = $this->kernel->boot();
        }

        $this->isRunning = true;
        $startResult['started'] = true;

        Log::info('[CognitiveLoop] Cognitive loop started', [
            'loop_id' => $this->loopId,
        ]);

        return $startResult;
    }

    public function stop(): array
    {
        Log::info('[CognitiveLoop] Stopping cognitive loop', [
            'loop_id' => $this->loopId,
        ]);

        $this->isRunning = false;

        return [
            'loop_id' => $this->loopId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'stopped' => true,
            'total_cycles' => $this->cycleCount,
        ];
    }

    public function runCycle(array $input, int $priority = self::CYCLE_PRIORITY_NORMAL): array
    {
        if (!$this->isRunning) {
            return [
                'error' => 'Cognitive loop is not running',
                'loop_id' => $this->loopId,
            ];
        }

        $cycleId = uniqid('loop_cycle_', true);

        Log::info('[CognitiveLoop] Running cognitive cycle', [
            'loop_cycle_id' => $cycleId,
            'loop_id' => $this->loopId,
            'priority' => $priority,
        ]);

        $cycleStart = microtime(true);
        $cycleResult = $this->kernel->processCycle($input);

        $cycleRecord = [
            'loop_cycle_id' => $cycleId,
            'kernel_cycle_id' => $cycleResult['cycle_id'] ?? null,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'priority' => $priority,
            'input' => $input,
            'result' => $cycleResult,
            'duration_ms' => $cycleResult['duration_ms'] ?? 0,
            'success' => !isset($cycleResult['error']),
        ];

        $this->cycleHistory[] = $cycleRecord;
        $this->cycleCount++;

        if (count($this->cycleHistory) > $this->loopConfig['max_history_size']) {
            array_shift($this->cycleHistory);
        }

        Log::info('[CognitiveLoop] Cognitive cycle complete', [
            'loop_cycle_id' => $cycleId,
            'duration_ms' => $cycleRecord['duration_ms'],
        ]);

        return $cycleRecord;
    }

    public function runBatch(array $inputs, int $priority = self::CYCLE_PRIORITY_NORMAL): array
    {
        $batchId = uniqid('batch_', true);

        Log::info('[CognitiveLoop] Running batch cognitive cycles', [
            'batch_id' => $batchId,
            'inputs_count' => count($inputs),
        ]);

        $batchStart = microtime(true);
        $results = [];

        foreach ($inputs as $index => $input) {
            $results[] = $this->runCycle($input, $priority);
        }

        $batchDuration = round((microtime(true) - $batchStart) * 1000, 2);

        return [
            'batch_id' => $batchId,
            'loop_id' => $this->loopId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'inputs_count' => count($inputs),
            'results_count' => count($results),
            'success_count' => count(array_filter($results, fn($r) => $r['success'])),
            'duration_ms' => $batchDuration,
            'average_cycle_ms' => $batchDuration / max(1, count($results)),
            'results' => $results,
        ];
    }

    public function processEvent(object $event, int $priority = self::CYCLE_PRIORITY_NORMAL): array
    {
        $input = $this->eventToInput($event);
        return $this->runCycle($input, $priority);
    }

    protected function eventToInput(object $event): array
    {
        return [
            'event_type' => $event->eventType ?? 'unknown',
            'event_id' => $event->eventId ?? null,
            'user_id' => $event->userId ?? null,
            'payload' => $event->payload ?? [],
            'timestamp' => $event->timestamp ?? Carbon::now()->toDateTimeString(),
        ];
    }

    public function setMode(string $mode): self
    {
        $validModes = [self::LOOP_MODE_CONTINUOUS, self::LOOP_MODE_BATCH, self::LOOP_MODE_EVENT_DRIVEN];

        if (in_array($mode, $validModes)) {
            $this->loopConfig['mode'] = $mode;

            Log::info('[CognitiveLoop] Loop mode changed', [
                'loop_id' => $this->loopId,
                'new_mode' => $mode,
            ]);
        }

        return $this;
    }

    public function getRecentCycles(int $limit = 10): array
    {
        return array_slice(array_reverse($this->cycleHistory), 0, $limit);
    }

    public function getCycleStats(): array
    {
        $total = count($this->cycleHistory);

        if ($total === 0) {
            return [
                'total_cycles' => 0,
                'success_rate' => 0,
                'average_duration_ms' => 0,
            ];
        }

        $successful = count(array_filter($this->cycleHistory, fn($c) => $c['success']));
        $totalDuration = array_sum(array_column($this->cycleHistory, 'duration_ms'));

        return [
            'total_cycles' => $total,
            'successful' => $successful,
            'failed' => $total - $successful,
            'success_rate' => round($successful / $total * 100, 2),
            'average_duration_ms' => round($totalDuration / $total, 2),
            'total_duration_ms' => $totalDuration,
        ];
    }

    public function getKernel(): CognitiveKernel
    {
        return $this->kernel;
    }

    public function isRunning(): bool
    {
        return $this->isRunning;
    }

    public function toArray(): array
    {
        return [
            'loop_id' => $this->loopId,
            'kernel_id' => $this->kernel->getKernelId() ?? null,
            'is_running' => $this->isRunning,
            'loop_config' => $this->loopConfig,
            'cycle_count' => $this->cycleCount,
            'cycle_history_count' => count($this->cycleHistory),
            'stats' => $this->getCycleStats(),
        ];
    }
}
