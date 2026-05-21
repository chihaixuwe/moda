<?php

namespace App\AI\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExperienceReplay
{
    protected string $replayId;
    protected string $agentId;
    protected array $config;
    protected array $experienceBuffer;
    protected array $priorityIndex;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const PRIORITY_TD_ERROR = 'td_error';
    public const PRIORITY_REWARD = 'reward';
    public const PRIORITY_NOVELTY = 'novety';
    public const PRIORITY_RECENCY = 'recency';

    public function __construct(string $agentId, array $config = [])
    {
        $this->replayId = uniqid('experience_replay_', true);
        $this->agentId = $agentId;
        $this->config = array_merge([
            'buffer_size' => 100000,
            'batch_size' => 32,
            'priority_scheme' => self::PRIORITY_TD_ERROR,
            'alpha' => 0.6,
            'beta' => 0.4,
        ], $config);
        $this->experienceBuffer = [];
        $this->priorityIndex = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(string $agentId, array $config = []): self
    {
        return new self($agentId, $config);
    }

    public function getReplayId(): string
    {
        return $this->replayId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function storeExperience(array $state, array $action, float $reward, array $nextState, bool $done = false, float $priority = null): array
    {
        Log::info("[ExperienceReplay] Storing experience", [
            'replay_id' => $this->replayId,
            'agent_id' => $this->agentId,
            'reward' => $reward,
        ]);

        $experience = [
            'experience_id' => uniqid('exp_', true),
            'agent_id' => $this->agentId,
            'state' => $state,
            'action' => $action,
            'reward' => $reward,
            'next_state' => $nextState,
            'done' => $done,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'priority' => $priority ?? $this->calculatePriority($reward, $done),
            'td_error' => $priority ?? null,
        ];

        $this->experienceBuffer[] = $experience;
        $this->indexExperience($experience);
        $this->enforceBufferLimit();
        $this->updatedAt = Carbon::now();

        return $experience;
    }

    public function storeSuccessExperience(array $state, array $action, float $profit, array $nextState): array
    {
        return $this->storeExperience($state, $action, $profit, $nextState, false, 1.0);
    }

    public function storeFailureExperience(array $state, array $action, float $loss, array $nextState): array
    {
        return $this->storeExperience($state, $action, $loss, $nextState, true, 0.9);
    }

    protected function calculatePriority(float $reward, bool $done): float
    {
        $priority = match ($this->config['priority_scheme']) {
            self::PRIORITY_REWARD => abs($reward),
            self::PRIORITY_NOVELTY => mt_rand(50, 100) / 100,
            self::PRIORITY_RECENCY => 1.0,
            default => abs($reward) + ($done ? 0.5 : 0),
        };

        return max(0.01, min(1.0, $priority));
    }

    protected function indexExperience(array $experience): void
    {
        $this->priorityIndex[$experience['experience_id']] = $experience['priority'];
    }

    protected function enforceBufferLimit(): void
    {
        if (count($this->experienceBuffer) > $this->config['buffer_size']) {
            usort($this->experienceBuffer, function($a, $b) {
                if ($a['priority'] !== $b['priority']) {
                    return $b['priority'] <=> $a['priority'];
                }
                return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
            });

            $this->experienceBuffer = array_slice($this->experienceBuffer, 0, $this->config['buffer_size']);
            $this->rebuildIndex();
        }
    }

    protected function rebuildIndex(): void
    {
        $this->priorityIndex = [];
        foreach ($this->experienceBuffer as $experience) {
            $this->indexExperience($experience);
        }
    }

    public function sampleBatch(int $batchSize = null): array
    {
        $size = $batchSize ?? $this->config['batch_size'];
        
        if (count($this->experienceBuffer) < $size) {
            return $this->experienceBuffer;
        }

        $priorities = $this->priorityIndex;
        $totalPriority = array_sum($priorities);
        
        if ($totalPriority <= 0) {
            $keys = array_rand($this->experienceBuffer, $size);
            return array_intersect_key($this->experienceBuffer, array_flip($keys));
        }

        $probabilities = [];
        foreach ($priorities as $id => $p) {
            $probabilities[$id] = pow($p, $this->config['alpha']) / $totalPriority;
        }

        arsort($probabilities);
        $topIds = array_slice(array_keys($probabilities), 0, $size);

        $batch = [];
        foreach ($this->experienceBuffer as $experience) {
            if (in_array($experience['experience_id'], $topIds)) {
                $batch[] = $experience;
            }
        }

        return $batch;
    }

    public function sampleRecent(int $limit = 100): array
    {
        $experiences = $this->experienceBuffer;
        usort($experiences, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($experiences, 0, $limit);
    }

    public function sampleHighReward(int $limit = 50): array
    {
        $experiences = array_filter($this->experienceBuffer, function($e) {
            return $e['reward'] > 0;
        });

        usort($experiences, function($a, $b) {
            return $b['reward'] <=> $a['reward'];
        });

        return array_slice($experiences, 0, $limit);
    }

    public function sampleFailures(int $limit = 50): array
    {
        $experiences = array_filter($this->experienceBuffer, function($e) {
            return $e['done'] || $e['reward'] < 0;
        });

        usort($experiences, function($a, $b) {
            return $a['reward'] <=> $b['reward'];
        });

        return array_slice($experiences, 0, $limit);
    }

    public function updatePriority(string $experienceId, float $newPriority): array
    {
        $index = array_search($experienceId, array_column($this->experienceBuffer, 'experience_id'));
        
        if ($index === false) {
            return [
                'status' => 'error',
                'error' => 'Experience not found',
            ];
        }

        $oldPriority = $this->experienceBuffer[$index]['priority'];
        $this->experienceBuffer[$index]['priority'] = max(0.01, min(1.0, $newPriority));
        $this->experienceBuffer[$index]['td_error'] = $newPriority;
        $this->priorityIndex[$experienceId] = $newPriority;
        $this->updatedAt = Carbon::now();

        return [
            'experience_id' => $experienceId,
            'old_priority' => $oldPriority,
            'new_priority' => $newPriority,
        ];
    }

    public function getReplayStats(): array
    {
        $totalReward = array_sum(array_column($this->experienceBuffer, 'reward'));
        $avgReward = !empty($this->experienceBuffer) ? $totalReward / count($this->experienceBuffer) : 0;
        $successCount = count(array_filter($this->experienceBuffer, fn($e) => $e['reward'] > 0));
        $failureCount = count(array_filter($this->experienceBuffer, fn($e) => $e['done'] || $e['reward'] < 0));

        return [
            'replay_id' => $this->replayId,
            'agent_id' => $this->agentId,
            'buffer_size' => count($this->experienceBuffer),
            'max_buffer' => $this->config['buffer_size'],
            'total_reward' => $totalReward,
            'avg_reward' => $avgReward,
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'priority_scheme' => $this->config['priority_scheme'],
        ];
    }

    public function getExperienceBuffer(): array
    {
        return $this->experienceBuffer;
    }

    public function toArray(): array
    {
        return [
            'replay_id' => $this->replayId,
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'stats' => $this->getReplayStats(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $stats = $this->getReplayStats();
        $text = "【Experience Replay】\n";
        $text .= "Replay ID: {$this->replayId}\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Buffer Size: {$stats['buffer_size']}/{$stats['max_buffer']}\n";
        $text .= "Total Reward: " . number_format($stats['total_reward'], 2) . "\n";
        $text .= "Avg Reward: " . number_format($stats['avg_reward'], 4) . "\n";
        $text .= "Successes: {$stats['success_count']}\n";
        $text .= "Failures: {$stats['failure_count']}\n";
        $text .= "Priority Scheme: {$stats['priority_scheme']}\n";
        $text .= "🎯 Purpose: Reinforcement learning core - Which past decisions made money? Which caused risks? AI retrains strategies automatically\n";

        return $text;
    }
}
