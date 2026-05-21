<?php

namespace App\AI\Simulation;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SimulationResultAnalyzer
{
    protected Collection $runs;
    protected array $analysis;
    protected array $issues;
    protected array $recommendations;
    protected array $summary;

    public function __construct()
    {
        $this->runs = new Collection();
        $this->analysis = [];
        $this->issues = [];
        $this->recommendations = [];
        $this->summary = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function addRun(SimulationRunner $run): self
    {
        $this->runs->push($run);
        return $this;
    }

    public function getRuns(): Collection
    {
        return $this->runs;
    }

    public function analyze(): array
    {
        $this->analysis = [];
        $this->issues = [];
        $this->recommendations = [];

        $this->summary = $this->calculateSummary();
        $this->issues = $this->detectIssues();
        $this->recommendations = $this->generateRecommendations();

        $this->analysis = [
            'summary' => $this->summary,
            'issues' => $this->issues,
            'recommendations' => $this->recommendations,
        ];

        Log::info("[SimulationResultAnalyzer] Analysis complete", [
            'total_runs' => $this->runs->count(),
            'success_rate' => $this->summary['success_rate'] ?? 0,
            'issue_count' => count($this->issues),
        ]);

        return $this->analysis;
    }

    protected function calculateSummary(): array
    {
        $totalRuns = $this->runs->count();
        $successRuns = $this->runs->filter(fn($r) => $r->isSuccess())->count();
        $totalSteps = $this->runs->sum(fn($r) => $r->getStepCount());
        $successSteps = $this->runs->sum(fn($r) => $r->getSuccessStepCount());
        $failedSteps = $this->runs->sum(fn($r) => $r->getFailedStepCount());
        $totalErrors = $this->runs->sum(fn($r) => count($r->getErrors()));

        $avgDurationSeconds = $totalRuns > 0
            ? $this->runs->avg(fn($r) => $r->getDurationSeconds() ?? 0)
            : 0;

        $successRate = $totalRuns > 0 ? round(($successRuns / $totalRuns) * 100, 1) : 0;
        $stepSuccessRate = $totalSteps > 0 ? round(($successSteps / $totalSteps) * 100, 1) : 0;

        $scenarioStats = [];
        foreach ($this->runs->groupBy(fn($r) => $r->getScenarioId()) as $scenarioId => $scenarioRuns) {
            $scenarioRuns = Collection::wrap($scenarioRuns);
            $scenarioStats[$scenarioId] = [
                'name' => $scenarioRuns->first()?->getScenarioName() ?? $scenarioId,
                'total_runs' => $scenarioRuns->count(),
                'success_runs' => $scenarioRuns->filter(fn($r) => $r->isSuccess())->count(),
                'success_rate' => $scenarioRuns->count() > 0
                    ? round(($scenarioRuns->filter(fn($r) => $r->isSuccess())->count() / $scenarioRuns->count()) * 100, 1)
                    : 0,
            ];
        }

        return [
            'total_runs' => $totalRuns,
            'success_runs' => $successRuns,
            'failed_runs' => $totalRuns - $successRuns,
            'success_rate' => $successRate,
            'total_steps' => $totalSteps,
            'success_steps' => $successSteps,
            'failed_steps' => $failedSteps,
            'step_success_rate' => $stepSuccessRate,
            'total_errors' => $totalErrors,
            'avg_duration_seconds' => round($avgDurationSeconds, 2),
            'scenario_stats' => $scenarioStats,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function detectIssues(): array
    {
        $issues = [];

        foreach ($this->runs as $run) {
            foreach ($run->getErrors() as $error) {
                $issues[] = [
                    'type' => 'error',
                    'severity' => 'high',
                    'run_id' => $run->getRunId(),
                    'scenario_id' => $run->getScenarioId(),
                    'message' => $error['error'] ?? 'Unknown error',
                    'context' => $error['context'] ?? [],
                ];
            }
        }

        $successRate = $this->summary['success_rate'] ?? 0;
        if ($successRate < 80) {
            $issues[] = [
                'type' => 'low_success_rate',
                'severity' => 'high',
                'message' => "Overall success rate is low ({$successRate}%)",
                'recommendation' => 'Review failing scenarios and fix critical issues',
            ];
        }

        $stepSuccessRate = $this->summary['step_success_rate'] ?? 0;
        if ($stepSuccessRate < 90) {
            $issues[] = [
                'type' => 'low_step_success_rate',
                'severity' => 'medium',
                'message' => "Step success rate is low ({$stepSuccessRate}%)",
                'recommendation' => 'Review individual step implementations',
            ];
        }

        $avgDuration = $this->summary['avg_duration_seconds'] ?? 0;
        if ($avgDuration > 60) {
            $issues[] = [
                'type' => 'slow_execution',
                'severity' => 'medium',
                'message' => "Average execution time is high ({$avgDuration}s)",
                'recommendation' => 'Optimize performance bottlenecks',
            ];
        }

        return $issues;
    }

    protected function generateRecommendations(): array
    {
        $recommendations = [];

        $recommendations[] = [
            'priority' => 'high',
            'category' => 'stability',
            'title' => 'Fix critical errors',
            'description' => 'Address all high-severity issues first',
        ];

        $recommendations[] = [
            'priority' => 'high',
            'category' => 'success_rate',
            'title' => 'Improve success rate',
            'description' => 'Target success rate > 95%',
        ];

        $recommendations[] = [
            'priority' => 'medium',
            'category' => 'performance',
            'title' => 'Optimize execution speed',
            'description' => 'Target average duration < 30 seconds',
        ];

        $recommendations[] = [
            'priority' => 'medium',
            'category' => 'coverage',
            'title' => 'Add more scenarios',
            'description' => 'Cover edge cases and failure modes',
        ];

        $recommendations[] = [
            'priority' => 'low',
            'category' => 'monitoring',
            'title' => 'Set up continuous simulation',
            'description' => 'Run simulations automatically on code changes',
        ];

        return $recommendations;
    }

    public function getAnalysis(): array
    {
        return $this->analysis;
    }

    public function getSummary(): array
    {
        return $this->summary;
    }

    public function getIssues(): array
    {
        return $this->issues;
    }

    public function getHighSeverityIssues(): array
    {
        return array_filter($this->issues, fn($i) => ($i['severity'] ?? '') === 'high');
    }

    public function getRecommendations(): array
    {
        return $this->recommendations;
    }

    public function getHighPriorityRecommendations(): array
    {
        return array_filter($this->recommendations, fn($r) => ($r['priority'] ?? '') === 'high');
    }

    public function toArray(): array
    {
        return [
            'runs_count' => $this->runs->count(),
            'analysis' => $this->analysis,
            'summary' => $this->summary,
            'issues' => $this->issues,
            'high_severity_issues' => $this->getHighSeverityIssues(),
            'recommendations' => $this->recommendations,
            'high_priority_recommendations' => $this->getHighPriorityRecommendations(),
        ];
    }

    public function toText(): string
    {
        $text = "【Simulation Result Analyzer】\n\n";
        $text .= "📊 总览\n";

        if (!empty($this->summary)) {
            $text .= "  总运行次数: {$this->summary['total_runs']}\n";
            $text .= "  成功: {$this->summary['success_runs']}\n";
            $text .= "  失败: {$this->summary['failed_runs']}\n";
            $text .= "  成功率: {$this->summary['success_rate']}%\n";
            $text .= "  总步骤: {$this->summary['total_steps']}\n";
            $text .= "  步骤成功率: {$this->summary['step_success_rate']}%\n";
            $text .= "  总错误: {$this->summary['total_errors']}\n";
            $text .= "  平均耗时: {$this->summary['avg_duration_seconds']}s\n";
        }

        if (!empty($this->issues)) {
            $text .= "\n---\n";
            $text .= "⚠️  发现问题 (" . count($this->issues) . ")\n";

            foreach ($this->issues as $index => $issue) {
                $severity = $issue['severity'] ?? 'unknown';
                $type = $issue['type'] ?? 'unknown';
                $message = $issue['message'] ?? 'Unknown issue';

                $severityIcon = $severity === 'high' ? '🔴' : ($severity === 'medium' ? '🟡' : '🟢');

                $text .= "\n  {$severityIcon} [{$type}] {$message}\n";

                if (isset($issue['recommendation'])) {
                    $text .= "      建议: {$issue['recommendation']}\n";
                }
            }
        }

        if (!empty($this->recommendations)) {
            $text .= "\n---\n";
            $text .= "💡 建议\n";

            foreach ($this->recommendations as $index => $rec) {
                $priority = $rec['priority'] ?? 'unknown';
                $category = $rec['category'] ?? 'unknown';
                $title = $rec['title'] ?? 'Unknown';
                $description = $rec['description'] ?? '';

                $priorityIcon = $priority === 'high' ? '🔴' : ($priority === 'medium' ? '🟡' : '🟢');

                $text .= "\n  {$priorityIcon} [{$category}] {$title}\n";
                $text .= "      {$description}\n";
            }
        }

        return $text;
    }
}
