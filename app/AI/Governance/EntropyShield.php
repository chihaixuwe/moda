<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EntropyShield
{
    protected string $shieldId;
    protected array $config;
    protected array $history;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->shieldId = uniqid('entropy_shield_', true);
        $this->config = array_merge([
            'max_memory_mb' => 1024,
            'max_execution_ms' => 12000,
            'max_error_rate' => 0.08,
            'max_anomaly_score' => 0.45,
            'monitoring_window' => 50,
            'rollback_on_veto' => true,
        ], $config);
        $this->history = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getShieldId(): string
    {
        return $this->shieldId;
    }

    public function monitor(callable $callback, string $context = ''): array
    {
        $start = microtime(true);
        $memoryBefore = memory_get_usage(true);
        $result = null;
        $exception = null;

        try {
            $result = $callback();
        } catch (\Throwable $throwable) {
            $exception = $throwable;
        }

        $duration = (microtime(true) - $start) * 1000;
        $memoryAfter = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);

        $record = [
            'record_id' => uniqid('entropy_record_', true),
            'context' => $context,
            'duration_ms' => round($duration, 2),
            'memory_bytes' => $memoryAfter,
            'peak_memory_bytes' => $peakMemory,
            'exception' => $exception ? $exception->getMessage() : null,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $record['anomaly_score'] = $this->assessAnomaly($record);
        $record['vetoed'] = $this->shouldVeto($record);

        $this->history[] = $record;
        $this->trimHistory();
        $this->updatedAt = Carbon::now();

        Log::warning('[EntropyShield] Execution monitor record', $record);

        if ($record['vetoed']) {
            $this->triggerVeto($record);
        }

        return [
            'result' => $result,
            'exception' => $exception,
            'record' => $record,
        ];
    }

    protected function assessAnomaly(array $record): float
    {
        $memoryScore = min(1.0, $record['peak_memory_bytes'] / ($this->config['max_memory_mb'] * 1024 * 1024));
        $timeScore = min(1.0, $record['duration_ms'] / $this->config['max_execution_ms']);
        $exceptionScore = $record['exception'] ? 0.7 : 0.0;

        return min(1.0, ($memoryScore * 0.4) + ($timeScore * 0.4) + $exceptionScore);
    }

    protected function shouldVeto(array $record): bool
    {
        if ($record['exception']) {
            return true;
        }

        if ($record['anomaly_score'] >= $this->config['max_anomaly_score']) {
            return true;
        }

        return false;
    }

    protected function triggerVeto(array $record): void
    {
        Log::channel('ai_audit')->critical('[EntropyShield] Master veto triggered', [
            'shield_id' => $this->shieldId,
            'record' => $record,
            'rollback_on_veto' => $this->config['rollback_on_veto'],
        ]);

        if ($this->config['rollback_on_veto']) {
            $this->scheduleRollback($record);
        }
    }

    protected function scheduleRollback(array $record): void
    {
        Cache::put("entropy_shield_rollback_{$this->shieldId}", [
            'record' => $record,
            'scheduled_at' => Carbon::now()->toDateTimeString(),
        ], 3600);
    }

    protected function trimHistory(): void
    {
        if (count($this->history) > $this->config['monitoring_window']) {
            $this->history = array_slice($this->history, -$this->config['monitoring_window']);
        }
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function getState(): array
    {
        return [
            'shield_id' => $this->shieldId,
            'config' => $this->config,
            'history_count' => count($this->history),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Entropy Shield】\n";
        $text .= "Shield ID: {$this->shieldId}\n";
        $text .= "Max Memory: {$this->config['max_memory_mb']} MB\n";
        $text .= "Max Execution: {$this->config['max_execution_ms']} ms\n";
        $text .= "Anomaly Threshold: {$this->config['max_anomaly_score']}\n";
        $text .= "Rollback on Veto: " . ($this->config['rollback_on_veto'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "History Entries: " . count($this->history) . "\n";

        return $text;
    }
}
