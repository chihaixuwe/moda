<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;

class CivilizationTimeEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $currentTime;
    protected array $timelineHistory;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('civilization_time_', true);
        $this->config = array_merge([
            'start_year' => 2026,
            'time_scale' => 10,
            'max_projection_years' => 1000,
        ], $config);
        $this->currentTime = Carbon::create($this->config['start_year'], 1, 1, 0);
        $this->timelineHistory = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function advanceYears(int $years): Carbon
    {
        $this->currentTime = $this->currentTime->addYears($years);
        $this->timelineHistory[] = [
            'advanced_by' => $years,
            'year' => $this->currentTime->year,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $this->currentTime;
    }

    public function projectHorizon(int $years): array
    {
        $timeline = [];
        $step = max(1, (int) ceil($years / 5));

        for ($offset = 0; $offset <= $years; $offset += $step) {
            $timeline[] = $this->currentTime->copy()->addYears($offset)->year;
        }

        return $timeline;
    }

    public function getCurrentEra(): string
    {
        $year = $this->currentTime->year;

        if ($year < 2100) {
            return 'near_future';
        }

        if ($year < 2500) {
            return 'mid_future';
        }

        return 'far_future';
    }

    public function getTimeState(): array
    {
        return [
            'year' => $this->currentTime->year,
            'era' => $this->getCurrentEra(),
            'timeline_history' => $this->timelineHistory,
        ];
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'current_time' => $this->currentTime->toDateTimeString(),
            'timeline_history' => $this->timelineHistory,
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Time Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Current Year: {$this->currentTime->year}\n";
        $text .= "Era: " . $this->getCurrentEra() . "\n";
        $text .= "Time Scale: {$this->config['time_scale']}\n";
        $text .= "🌌 Purpose: 百年/千年时间系统 - 处理文明级时间投影、趋势与规划周期\n";

        return $text;
    }
}
