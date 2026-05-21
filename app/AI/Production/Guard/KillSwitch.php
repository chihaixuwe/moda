<?php

namespace App\AI\Production\Guard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class KillSwitch
{
    protected string $switchId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const STATUS_OK = 'ok';
    public const STATUS_WARNING = 'warning';
    public const STATUS_EMERGENCY = 'emergency';

    public function __construct(array $config = [])
    {
        $this->switchId = uniqid('kill_switch_', true);
        $this->config = array_merge([
            'production_mode' => false,
            'max_daily_loss' => 1000,
            'max_consecutive_losses' => 3,
            'emergency_contacts' => [],
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSwitchId(): string
    {
        return $this->switchId;
    }

    public function check(): bool
    {
        Log::info("[KillSwitch] Performing system safety check", [
            'switch_id' => $this->switchId,
        ]);

        $status = $this->calculateStatus();
        
        if ($status === self::STATUS_EMERGENCY) {
            Log::critical("[KillSwitch] EMERGENCY STOP ACTIVATED", [
                'switch_id' => $this->switchId,
            ]);
            throw new \Exception("EMERGENCY STOP ACTIVATED - System halted for safety");
        }

        if ($status === self::STATUS_WARNING) {
            Log::warning("[KillSwitch] System in warning state", [
                'switch_id' => $this->switchId,
            ]);
        }

        $this->updatedAt = Carbon::now();

        Log::info("[KillSwitch] Safety check passed", [
            'status' => $status,
        ]);

        return true;
    }

    protected function calculateStatus(): string
    {
        $status = self::STATUS_OK;

        if (!$this->config['production_mode']) {
            Log::warning("[KillSwitch] Production mode not enabled");
            return self::STATUS_WARNING;
        }

        $todayLoss = $this->getTodayLoss();
        if ($todayLoss > $this->config['max_daily_loss']) {
            Log::critical("[KillSwitch] Daily loss limit exceeded", [
                'today_loss' => $todayLoss,
                'max_daily_loss' => $this->config['max_daily_loss'],
            ]);
            return self::STATUS_EMERGENCY;
        }

        $consecutiveLosses = $this->getConsecutiveLosses();
        if ($consecutiveLosses >= $this->config['max_consecutive_losses']) {
            Log::critical("[KillSwitch] Max consecutive losses reached", [
                'consecutive_losses' => $consecutiveLosses,
                'max_consecutive_losses' => $this->config['max_consecutive_losses'],
            ]);
            return self::STATUS_EMERGENCY;
        }

        return $status;
    }

    protected function getTodayLoss(): float
    {
        return 0;
    }

    protected function getConsecutiveLosses(): int
    {
        return 0;
    }

    public function emergencyStop(): void
    {
        Log::critical("[KillSwitch] MANUAL EMERGENCY STOP ACTIVATED", [
            'switch_id' => $this->switchId,
        ]);
        throw new \Exception("MANUAL EMERGENCY STOP ACTIVATED");
    }

    public function toArray(): array
    {
        return [
            'switch_id' => $this->switchId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Kill Switch】\n" .
               "Switch ID: {$this->switchId}\n" .
               "Production Mode: " . ($this->config['production_mode'] ? 'Yes' : 'No') . "\n" .
               "Max Daily Loss: ¥{$this->config['max_daily_loss']}\n" .
               "Max Consecutive Losses: {$this->config['max_consecutive_losses']}\n";
    }
}
