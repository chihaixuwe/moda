<?php

namespace App\AI\MetaCivilization\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationGuard
{
    protected string $guardId;
    protected array $config;
    protected array $alerts;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->guardId = uniqid('civilization_guard_', true);
        $this->config = array_merge([
            'alert_threshold' => 0.7,
            'mitigation_enabled' => true,
        ], $config);
        $this->alerts = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function inspect(array $systemState): array
    {
        $score = ($systemState['stability'] ?? 0.5) * 0.5 + (1 - ($systemState['risk'] ?? 0.5)) * 0.5;
        $alert = [];

        if ($score < $this->config['alert_threshold']) {
            $alert = [
                'alert_id' => uniqid('civilization_alert_', true),
                'severity' => $score < 0.4 ? 'critical' : 'warning',
                'message' => 'Civilization safety risk detected',
                'score' => round($score, 2),
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
            $this->alerts[] = $alert;
            $this->updatedAt = Carbon::now();
            Log::warning('[CivilizationGuard] Safety alert', $alert);
        }

        return [
            'score' => round($score, 2),
            'alert' => $alert,
            'safe' => empty($alert),
        ];
    }

    public function getAlerts(): array
    {
        return $this->alerts;
    }

    public function toArray(): array
    {
        return [
            'guard_id' => $this->guardId,
            'config' => $this->config,
            'alert_count' => count($this->alerts),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Guard】\n";
        $text .= "Guard ID: {$this->guardId}\n";
        $text .= "Alerts: " . count($this->alerts) . "\n";
        $text .= "🛡️ Purpose: 文明安全守护 - 监测并发出文明级风险警报\n";

        return $text;
    }
}
