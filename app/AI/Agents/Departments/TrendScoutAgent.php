<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;

class TrendScoutAgent extends BaseAgent
{
    protected string $name = 'trend-scout-agent';
    protected string $description = '负责流行趋势探测与时间序列分析的 Agent';
    protected array $capabilities = [
        'analyze_trend_signals',
        'score_trends',
    ];

    protected function doExecuteTask(AgentTask $task): array
    {
        $type = $task->getTaskType();
        switch ($type) {
            case 'analyze_trend_signals':
                return $this->analyze($task);
            case 'score_trends':
                return $this->score($task);
            default:
                throw new \Exception("Unknown task: {$type}");
        }
    }

    protected function analyze(AgentTask $task): array
    {
        // stub: return trending tags
        return [
            'trends' => [
                ['tag' => 'minimalism', 'weight' => 0.92],
                ['tag' => 'metallic', 'weight' => 0.61],
            ],
        ];
    }

    protected function score(AgentTask $task): array
    {
        $candidates = $task->get('candidates', []);
        // stub scoring
        return [
            'scores' => array_map(fn($c) => ['id' => $c['id'] ?? null, 'score' => rand(60, 95)/100], $candidates),
        ];
    }
}
