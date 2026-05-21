<?php

namespace App\AI\Reality\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExecutionSandboxMode
{
    protected string $sandboxId;
    protected bool $enabled;
    protected string $mode;
    protected float $realTrafficPercentage;
    protected array $sandboxHistory;
    protected array $config;
    protected Carbon $updatedAt;

    public const MODE_FULL_SANDBOX = 'full_sandbox';
    public const MODE_CANARY = 'canary';
    public const MODE_PRODUCTION = 'production';

    public function __construct(array $config = [])
    {
        $this->sandboxId = uniqid('sandbox_', true);
        $this->config = array_merge([
            'default_mode' => self::MODE_FULL_SANDBOX,
            'canary_percentage' => 10,
            'enable_logging' => true,
        ], $config);

        $this->mode = $this->config['default_mode'];
        $this->enabled = $this->mode !== self::MODE_PRODUCTION;
        $this->realTrafficPercentage = $this->mode === self::MODE_CANARY
            ? $this->config['canary_percentage']
            : 0;
        $this->sandboxHistory = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSandboxId(): string
    {
        return $this->sandboxId;
    }

    public function isSandboxed(): bool
    {
        return $this->enabled;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $validModes = [self::MODE_FULL_SANDBOX, self::MODE_CANARY, self::MODE_PRODUCTION];

        if (!in_array($mode, $validModes)) {
            throw new \InvalidArgumentException("Invalid sandbox mode: {$mode}");
        }

        $this->mode = $mode;
        $this->enabled = $mode !== self::MODE_PRODUCTION;

        if ($mode === self::MODE_CANARY) {
            $this->realTrafficPercentage = $this->config['canary_percentage'];
        } elseif ($mode === self::MODE_FULL_SANDBOX) {
            $this->realTrafficPercentage = 0;
        } else {
            $this->realTrafficPercentage = 100;
        }

        $this->updatedAt = Carbon::now();

        Log::info("[ExecutionSandboxMode] Mode changed", [
            'sandbox_id' => $this->sandboxId,
            'new_mode' => $mode,
        ]);

        return $this;
    }

    public function shouldExecuteReal(): bool
    {
        if ($this->mode === self::MODE_PRODUCTION) {
            return true;
        }

        if ($this->mode === self::MODE_FULL_SANDBOX) {
            return false;
        }

        $random = mt_rand(1, 100);
        $shouldExecute = $random <= $this->realTrafficPercentage;

        Log::info("[ExecutionSandboxMode] Canary roll check", [
            'sandbox_id' => $this->sandboxId,
            'random' => $random,
            'threshold' => $this->realTrafficPercentage,
            'should_execute' => $shouldExecute,
        ]);

        return $shouldExecute;
    }

    public function recordExecution(array $execution): array
    {
        $record = [
            'record_id' => uniqid('sandbox_record_', true),
            'execution' => $execution,
            'sandbox_mode' => $this->mode,
            'was_real' => $this->mode === self::MODE_PRODUCTION ||
                ($this->mode === self::MODE_CANARY && $this->shouldExecuteReal()),
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->sandboxHistory[] = $record;
        $this->updatedAt = Carbon::now();

        Log::info("[ExecutionSandboxMode] Execution recorded", $record);

        return $record;
    }

    public function enableFullSandbox(): self
    {
        return $this->setMode(self::MODE_FULL_SANDBOX);
    }

    public function enableCanary(float $percentage = null): self
    {
        if ($percentage !== null) {
            $this->config['canary_percentage'] = max(0, min(100, $percentage));
        }
        return $this->setMode(self::MODE_CANARY);
    }

    public function enableProduction(): self
    {
        return $this->setMode(self::MODE_PRODUCTION);
    }

    public function getSandboxHistory(): array
    {
        return $this->sandboxHistory;
    }

    public function toArray(): array
    {
        return [
            'sandbox_id' => $this->sandboxId,
            'mode' => $this->mode,
            'enabled' => $this->enabled,
            'real_traffic_percentage' => $this->realTrafficPercentage,
            'config' => $this->config,
            'history_count' => count($this->sandboxHistory),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $modeIcon = $this->mode === self::MODE_FULL_SANDBOX ? '🔒' :
            ($this->mode === self::MODE_CANARY ? '🐦' : '🚀');

        $text = "【Execution Sandbox Mode】\n";
        $text .= "Sandbox ID: {$this->sandboxId}\n";
        $text .= "Mode: {$modeIcon} {$this->mode}\n";
        $text .= "Enabled: " . ($this->enabled ? 'Yes' : 'No') . "\n";

        if ($this->mode === self::MODE_CANARY) {
            $text .= "Real Traffic: {$this->realTrafficPercentage}%\n";
        }

        $text .= "History: " . count($this->sandboxHistory) . " records\n";

        return $text;
    }
}
