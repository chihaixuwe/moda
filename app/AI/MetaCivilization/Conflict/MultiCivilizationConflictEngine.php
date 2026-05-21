<?php

namespace App\AI\MetaCivilization\Conflict;

use App\AI\MetaCivilization\Memory\GlobalMemoryGraph;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MultiCivilizationConflictEngine
{
    protected string $engineId;
    protected array $config;
    protected GlobalMemoryGraph $memoryGraph;
    protected array $conflictHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('conflict_engine_', true);
        $this->config = array_merge([
            'max_conflicts' => 50,
            'resolution_timeout' => 300,
            'fairness_weight' => 0.6,
        ], $config);
        $this->memoryGraph = GlobalMemoryGraph::make($config);
        $this->conflictHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function resolveConflict(array $civilizations, array $context = []): array
    {
        Log::info('[MultiCivilizationConflictEngine] Resolving conflict', [
            'engine_id' => $this->engineId,
            'civilizations' => array_column($civilizations, 'id'),
        ]);

        $conflictId = uniqid('conflict_', true);
        $scores = [];

        foreach ($civilizations as $civilization) {
            $scores[$civilization['id']] = ($civilization['power'] ?? 1) * ($civilization['stability'] ?? 1);
        }

        arsort($scores);
        $winner = key($scores);

        $resolution = [
            'conflict_id' => $conflictId,
            'winner' => $winner,
            'scores' => $scores,
            'context' => $context,
            'resolved_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->memoryGraph->addNode('conflict_resolution_' . $conflictId, $resolution, ['conflict', 'civilization']);
        $this->conflictHistory[] = $resolution;
        $this->updatedAt = Carbon::now();

        return $resolution;
    }

    public function evaluateCompetition(array $civilizations): array
    {
        $analysis = [];

        foreach ($civilizations as $civilization) {
            $analysis[$civilization['id']] = [
                'resilience' => min(1.0, ($civilization['stability'] ?? 1) * 0.6 + 0.4),
                'growth_potential' => min(1.0, ($civilization['innovation'] ?? 1) * 0.7 + 0.3),
                'risk' => min(1.0, 1 - ($civilization['stability'] ?? 0.1)),
            ];
        }

        return $analysis;
    }

    public function getConflictHistory(): array
    {
        return $this->conflictHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'conflict_count' => count($this->conflictHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Multi Civilization Conflict Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Max Conflicts: {$this->config['max_conflicts']}\n";
        $text .= "Resolution Timeout: {$this->config['resolution_timeout']}s\n";
        $text .= "Conflicts Resolved: " . count($this->conflictHistory) . "\n";
        $text .= "⚔️ Purpose: 多文明竞争 - 评估冲突、选择胜者、记录文明决策历史\n";

        return $text;
    }
}
