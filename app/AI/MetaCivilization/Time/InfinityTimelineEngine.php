<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InfinityTimelineEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $startTime;
    protected array $timelineHistory;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('infinity_timeline_', true);
        $this->config = array_merge([
            'century_horizon' => 100,
            'millennium_horizon' => 1000,
            'ten_thousand_horizon' => 10000,
        ], $config);
        $this->startTime = Carbon::now();
        $this->timelineHistory = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function simulateHorizon(string $horizon): array
    {
        $steps = $this->config[$horizon] ?? 0;
        $future = $this->startTime->addDays($steps);
        $record = [
            'horizon' => $horizon,
            'steps' => $steps,
            'future_date' => $future->toDateString(),
            'generated_at' => now()->toDateTimeString(),
        ];
        $this->timelineHistory[] = $record;
        Log::info('[InfinityTimelineEngine] Horizon simulated', $record);

        return $record;
    }

    public function getHistory(): array
    {
        return $this->timelineHistory;
    }
}
