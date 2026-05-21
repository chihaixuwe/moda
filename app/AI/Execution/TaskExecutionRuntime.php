<?php

namespace App\AI\Execution;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TaskExecutionRuntime
{
    protected array $tasks = [];
    protected array $taskStatus = [];
    protected array $completedTasks = [];

    public function executeTasks(array $plan): array
    {
        $executedTasks = [];
        $planTasks = $plan['tasks'] ?? [];
        $dependencies = $plan['dependencies'] ?? [];

        foreach ($planTasks as $task) {
            $taskId = $task['task_id'];

            if (!$this->canExecuteTask($taskId, $dependencies)) {
                $this->taskStatus[$taskId] = 'blocked';
                continue;
            }

            $this->taskStatus[$taskId] = 'running';
            $this->tasks[$taskId] = $task;

            try {
                $result = $this->executeSingleTask($task);
                $this->taskStatus[$taskId] = 'completed';
                $this->completedTasks[] = array_merge($task, ['result' => $result, 'completed_at' => now()->toDateTimeString()]);
                $executedTasks[] = array_merge($task, ['result' => $result]);
            } catch (\Exception $e) {
                $this->taskStatus[$taskId] = 'failed';
                Log::error('[TaskExecutionRuntime] Task failed', [
                    'task_id' => $taskId,
                    'error' => $e->getMessage(),
                ]);
                $executedTasks[] = array_merge($task, ['error' => $e->getMessage()]);
            }
        }

        return $executedTasks;
    }

    protected function canExecuteTask(string $taskId, array $dependencies): bool
    {
        foreach ($dependencies as $dep) {
            if ($dep['task'] === $taskId) {
                $dependsOn = $dep['depends_on'];
                if (($this->taskStatus[$dependsOn] ?? '') !== 'completed') {
                    return false;
                }
            }
        }
        return true;
    }

    protected function executeSingleTask(array $task): array
    {
        $taskId = $task['task_id'];
        $type = $task['type'];
        $steps = $task['steps'] ?? [];

        Log::info('[TaskExecutionRuntime] Executing task', [
            'task_id' => $taskId,
            'type' => $type,
        ]);

        $stepResults = [];

        foreach ($steps as $step) {
            $stepResult = $this->executeStep($type, $step, $task);
            $stepResults[] = [
                'step' => $step,
                'result' => $stepResult,
                'timestamp' => now()->toDateTimeString(),
            ];
        }

        Cache::put('task:' . $taskId, array_merge($task, ['step_results' => $stepResults]), 3600);

        return [
            'success' => true,
            'task_id' => $taskId,
            'type' => $type,
            'step_results' => $stepResults,
            'completed_at' => now()->toDateTimeString(),
        ];
    }

    protected function executeStep(string $taskType, string $step, array $task): array
    {
        switch ($taskType) {
            case 'crawl':
                return $this->executeCrawlStep($step, $task);
            case 'generate':
                return $this->executeGenerateStep($step, $task);
            case 'list':
                return $this->executeListStep($step, $task);
            case 'adjust_price':
                return $this->executePriceStep($step, $task);
            case 'recommend':
                return $this->executeRecommendStep($step, $task);
            case 'advertise':
                return $this->executeAdvertiseStep($step, $task);
            case 'swap_model':
                return $this->executeModelStep($step, $task);
            default:
                return ['status' => 'simulated', 'step' => $step];
        }
    }

    protected function executeCrawlStep(string $step, array $task): array
    {
        $simulations = [
            'analyze_trends' => ['trends_analyzed' => 15, 'time_seconds' => 2.3],
            'select_sources' => ['sources_selected' => 5, 'time_seconds' => 0.8],
            'crawl_content' => ['items_crawled' => 50, 'time_seconds' => 15.2],
            'process_data' => ['items_processed' => 45, 'time_seconds' => 3.1],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executeGenerateStep(string $step, array $task): array
    {
        $simulations = [
            'select_prompt' => ['prompt_selected' => 'design_brief_v3', 'time_seconds' => 0.5],
            'generate_design' => ['designs_generated' => 3, 'time_seconds' => 12.8],
            'review_quality' => ['quality_score' => 0.87, 'time_seconds' => 1.2],
            'optimize' => ['optimizations_applied' => 5, 'time_seconds' => 2.1],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executeListStep(string $step, array $task): array
    {
        $simulations = [
            'prepare_data' => ['products_prepared' => 10, 'time_seconds' => 1.5],
            'create_listing' => ['listings_created' => 10, 'time_seconds' => 5.2],
            'set_price' => ['prices_set' => 10, 'time_seconds' => 0.8],
            'sync_pos' => ['synced_to_pos' => 10, 'time_seconds' => 3.3],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executePriceStep(string $step, array $task): array
    {
        $simulations = [
            'analyze_market' => ['market_data_points' => 100, 'time_seconds' => 2.1],
            'calculate_adjustment' => ['adjustment_percent' => 5.2, 'time_seconds' => 0.5],
            'update_prices' => ['prices_updated' => 25, 'time_seconds' => 1.8],
            'monitor_impact' => ['monitoring_started' => true, 'time_seconds' => 0.3],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executeRecommendStep(string $step, array $task): array
    {
        $simulations = [
            'analyze_user' => ['user_profiles_analyzed' => 1000, 'time_seconds' => 3.5],
            'fetch_trends' => ['trends_fetched' => 20, 'time_seconds' => 1.2],
            'generate_recommendations' => ['recommendations_generated' => 500, 'time_seconds' => 2.8],
            'update_display' => ['display_updated' => true, 'time_seconds' => 0.5],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executeAdvertiseStep(string $step, array $task): array
    {
        $simulations = [
            'select_products' => ['products_selected' => 5, 'time_seconds' => 0.8],
            'create_creatives' => ['creatives_created' => 10, 'time_seconds' => 8.5],
            'set_budget' => ['budget_set' => 500, 'time_seconds' => 0.3],
            'launch_campaign' => ['campaign_launched' => true, 'time_seconds' => 1.2],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    protected function executeModelStep(string $step, array $task): array
    {
        $simulations = [
            'test_new_model' => ['test_score' => 0.92, 'time_seconds' => 30.5],
            'compare_performance' => ['improvement' => 0.08, 'time_seconds' => 2.1],
            'switch_traffic' => ['traffic_switched' => 50, 'time_seconds' => 0.5],
            'monitor' => ['monitoring_active' => true, 'time_seconds' => 0.2],
        ];

        return $simulations[$step] ?? ['status' => 'completed'];
    }

    public function getTaskStatus(string $taskId): ?array
    {
        return $this->tasks[$taskId] ?? Cache::get('task:' . $taskId);
    }

    public function cancelTask(string $taskId): bool
    {
        if (isset($this->taskStatus[$taskId]) && $this->taskStatus[$taskId] === 'running') {
            $this->taskStatus[$taskId] = 'cancelled';
            Log::info('[TaskExecutionRuntime] Task cancelled', ['task_id' => $taskId]);
            return true;
        }
        return false;
    }

    public function getCompletedTasks(int $limit = 20): array
    {
        return array_slice($this->completedTasks, -$limit);
    }

    public function getDashboardData(): array
    {
        return [
            'active_tasks' => array_filter($this->taskStatus, fn($status) => $status === 'running'),
            'pending_tasks' => array_filter($this->taskStatus, fn($status) => $status === 'pending'),
            'completed_count' => count($this->completedTasks),
            'blocked_count' => count(array_filter($this->taskStatus, fn($status) => $status === 'blocked')),
            'failed_count' => count(array_filter($this->taskStatus, fn($status) => $status === 'failed')),
        ];
    }
}
