<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class LongCycleCivilizationEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $currentTime;
    protected array $cycleHistory;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('long_cycle_civilization_', true);
        $this->config = array_merge([
            'day_loop' => 1,
            'year_loop' => 365,
            'century_loop' => 36500,
            'millennium_loop' => 365000,
        ], $config);
        $this->currentTime = Carbon::now();
        $this->cycleHistory = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function advanceCycle(string $cycle): Carbon
    {
        $steps = $this->config[$cycle] ?? 0;
        $this->currentTime = $this->currentTime->addDays($steps);
        $this->cycleHistory[] = [
            'cycle' => $cycle,
            'steps' => $steps,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'year' => $this->currentTime->year,
        ];

        Log::info('[LongCycleCivilizationEngine] Advanced cycle', ['cycle' => $cycle, 'steps' => $steps]);

        return $this->currentTime;
    }

    public function getCycleState(): array
    {
        return [
            'year' => $this->currentTime->year,
            'cycle_history' => $this->cycleHistory,
        ];
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'current_time' => $this->currentTime->toDateTimeString(),
            'cycle_history' => $this->cycleHistory,
        ];
    }

    public function toText(): string
    {
        $text = "【Long Cycle Civilization Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Current Year: {$this->currentTime->year}\n";
        $text .= "Cycle History: " . count($this->cycleHistory) . "\n";
        $text .= "⏳ Purpose: 万年时间引擎 - 管理日、年、世纪与千年循环\n";

        return $text;
    }
}
