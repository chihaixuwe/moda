<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BlackSwanTimelineGenerator
{
    protected string $generatorId;
    protected array $config;
    protected array $timelineHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->generatorId = uniqid('black_swan_timeline_', true);
        $this->config = array_merge([
            'event_chaos' => 0.2,
            'event_frequency' => 0.1,
        ], $config);
        $this->timelineHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function generate(array $context): array
    {
        $events = [];
        foreach ($context as $domain => $activity) {
            if (mt_rand(0, 100) / 100 < $this->config['event_frequency']) {
                $events[] = [
                    'domain' => $domain,
                    'description' => "Black swan event impacts {$domain}",
                    'impact' => min(1.0, ($activity['volatility'] ?? 0.5) + $this->config['event_chaos']),
                    'predicted_at' => Carbon::now()->addYears(mt_rand(1, 100))->toDateTimeString(),
                ];
            }
        }

        $record = [
            'timeline_id' => uniqid('black_swan_', true),
            'events' => $events,
            'context' => $context,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->timelineHistory[] = $record;
        $this->updatedAt = Carbon::now();

        Log::warning('[BlackSwanTimelineGenerator] Generated black swan timeline', $record);

        return $record;
    }

    public function getTimelineHistory(): array
    {
        return $this->timelineHistory;
    }

    public function toArray(): array
    {
        return [
            'generator_id' => $this->generatorId,
            'config' => $this->config,
            'timeline_count' => count($this->timelineHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Black Swan Timeline Generator】\n";
        $text .= "Generator ID: {$this->generatorId}\n";
        $text .= "Timelines: " . count($this->timelineHistory) . "\n";
        $text .= "🌌 Purpose: 黑天鹅时间线生成器 - 推演任意长周期突发事件\n";

        return $text;
    }
}
