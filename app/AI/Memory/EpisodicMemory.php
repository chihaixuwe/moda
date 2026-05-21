<?php

namespace App\AI\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EpisodicMemory
{
    protected string $memoryId;
    protected string $agentId;
    protected array $config;
    protected array $episodes;
    protected array $eventIndex;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const EVENT_TYPE_DECISION = 'decision';
    public const EVENT_TYPE_OBSERVATION = 'observation';
    public const EVENT_TYPE_ACTION = 'action';
    public const EVENT_TYPE_OUTCOME = 'outcome';
    public const EVENT_TYPE_FAILURE = 'failure';
    public const EVENT_TYPE_SUCCESS = 'success';

    public function __construct(string $agentId, array $config = [])
    {
        $this->memoryId = uniqid('episodic_memory_', true);
        $this->agentId = $agentId;
        $this->config = array_merge([
            'max_episodes' => 10000,
            'auto_indexing' => true,
            'temporal_clustering' => true,
        ], $config);
        $this->episodes = [];
        $this->eventIndex = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(string $agentId, array $config = []): self
    {
        return new self($agentId, $config);
    }

    public function getMemoryId(): string
    {
        return $this->memoryId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function recordEpisode(array $episode, string $type = self::EVENT_TYPE_OBSERVATION): array
    {
        Log::info("[EpisodicMemory] Recording episode", [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'type' => $type,
        ]);

        $record = [
            'episode_id' => uniqid('episode_', true),
            'agent_id' => $this->agentId,
            'type' => $type,
            'episode' => $episode,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'date' => Carbon::now()->toDateString(),
            'hour' => Carbon::now()->hour,
            'day_of_week' => Carbon::now()->dayOfWeek,
            'importance' => $episode['importance'] ?? 0.5,
            'context_tags' => $episode['tags'] ?? [],
        ];

        $this->episodes[] = $record;
        $this->indexEpisode($record);
        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $record;
    }

    public function recordDecision(array $decision, array $outcome = null): array
    {
        $episode = [
            'decision' => $decision,
            'outcome' => $outcome,
            'importance' => $outcome['importance'] ?? 0.7,
            'tags' => ['decision'],
        ];

        $type = $outcome['success'] ?? true ? self::EVENT_TYPE_SUCCESS : self::EVENT_TYPE_FAILURE;

        return $this->recordEpisode($episode, $type);
    }

    public function recordFailure(array $failure, array $context = []): array
    {
        $episode = [
            'failure' => $failure,
            'context' => $context,
            'importance' => 0.9,
            'tags' => ['failure', 'error'],
        ];

        return $this->recordEpisode($episode, self::EVENT_TYPE_FAILURE);
    }

    public function recordSuccess(array $success, array $context = []): array
    {
        $episode = [
            'success' => $success,
            'context' => $context,
            'importance' => 0.8,
            'tags' => ['success', 'achievement'],
        ];

        return $this->recordEpisode($episode, self::EVENT_TYPE_SUCCESS);
    }

    protected function indexEpisode(array $record): void
    {
        if (!$this->config['auto_indexing']) {
            return;
        }

        $this->eventIndex[$record['episode_id']] = [
            'type' => $record['type'],
            'timestamp' => $record['timestamp'],
            'date' => $record['date'],
            'importance' => $record['importance'],
        ];

        if (!empty($record['context_tags'])) {
            foreach ($record['context_tags'] as $tag) {
                if (!isset($this->eventIndex['tags'][$tag])) {
                    $this->eventIndex['tags'][$tag] = [];
                }
                $this->eventIndex['tags'][$tag][] = $record['episode_id'];
            }
        }

        if (!isset($this->eventIndex['dates'][$record['date']])) {
            $this->eventIndex['dates'][$record['date']] = [];
        }
        $this->eventIndex['dates'][$record['date']][] = $record['episode_id'];
    }

    protected function enforceLimits(): void
    {
        if (count($this->episodes) > $this->config['max_episodes']) {
            usort($this->episodes, function($a, $b) {
                if ($a['importance'] !== $b['importance']) {
                    return $b['importance'] <=> $a['importance'];
                }
                return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
            });

            $this->episodes = array_slice($this->episodes, 0, $this->config['max_episodes']);
            $this->rebuildIndex();
        }
    }

    protected function rebuildIndex(): void
    {
        $this->eventIndex = [];
        foreach ($this->episodes as $episode) {
            $this->indexEpisode($episode);
        }
    }

    public function retrieveByDate(string $date, int $limit = 100): array
    {
        if (!isset($this->eventIndex['dates'][$date])) {
            return [];
        }

        $episodeIds = $this->eventIndex['dates'][$date];
        $episodes = array_filter($this->episodes, function($e) use ($episodeIds) {
            return in_array($e['episode_id'], $episodeIds);
        });

        usort($episodes, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($episodes, 0, $limit);
    }

    public function retrieveByType(string $type, int $limit = 100): array
    {
        $episodes = array_filter($this->episodes, function($e) use ($type) {
            return $e['type'] === $type;
        });

        usort($episodes, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($episodes, 0, $limit);
    }

    public function retrieveByTag(string $tag, int $limit = 100): array
    {
        if (!isset($this->eventIndex['tags'][$tag])) {
            return [];
        }

        $episodeIds = $this->eventIndex['tags'][$tag];
        $episodes = array_filter($this->episodes, function($e) use ($episodeIds) {
            return in_array($e['episode_id'], $episodeIds);
        });

        usort($episodes, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($episodes, 0, $limit);
    }

    public function retrieveFailures(int $limit = 50): array
    {
        return $this->retrieveByType(self::EVENT_TYPE_FAILURE, $limit);
    }

    public function retrieveSuccesses(int $limit = 50): array
    {
        return $this->retrieveByType(self::EVENT_TYPE_SUCCESS, $limit);
    }

    public function retrieveRecent(int $limit = 100): array
    {
        $episodes = $this->episodes;
        usort($episodes, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($episodes, 0, $limit);
    }

    public function getMemoryStats(): array
    {
        $typeCounts = [];
        foreach ($this->episodes as $episode) {
            $type = $episode['type'];
            if (!isset($typeCounts[$type])) {
                $typeCounts[$type] = 0;
            }
            $typeCounts[$type]++;
        }

        return [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'total_episodes' => count($this->episodes),
            'type_breakdown' => $typeCounts,
            'date_range' => [
                'first' => !empty($this->episodes) ? $this->episodes[0]['date'] : null,
                'last' => !empty($this->episodes) ? end($this->episodes)['date'] : null,
            ],
        ];
    }

    public function getEpisodes(): array
    {
        return $this->episodes;
    }

    public function toArray(): array
    {
        return [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'stats' => $this->getMemoryStats(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $stats = $this->getMemoryStats();
        $text = "【Episodic Memory】\n";
        $text .= "Memory ID: {$this->memoryId}\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Total Episodes: {$stats['total_episodes']}\n";
        $text .= "Type Breakdown:\n";
        foreach ($stats['type_breakdown'] as $type => $count) {
            $text .= "  - {$type}: {$count}\n";
        }
        $text .= "🎯 Purpose: AI remembers specific events (e.g., 2026-05-18: inventory surge, purchase failure, cash flow tight, CEO forced downgrade purchase)\n";

        return $text;
    }
}
