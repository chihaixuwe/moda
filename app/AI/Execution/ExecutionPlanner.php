<?php

namespace App\AI\Execution;

use Illuminate\Support\Facades\Log;

class ExecutionPlanner
{
    protected array $planTemplates = [
        'crawl' => [
            'steps' => ['analyze_trends', 'select_sources', 'crawl_content', 'process_data'],
            'priority' => 'medium',
        ],
        'generate' => [
            'steps' => ['select_prompt', 'generate_design', 'review_quality', 'optimize'],
            'priority' => 'high',
        ],
        'list' => [
            'steps' => ['prepare_data', 'create_listing', 'set_price', 'sync_pos'],
            'priority' => 'medium',
        ],
        'adjust_price' => [
            'steps' => ['analyze_market', 'calculate_adjustment', 'update_prices', 'monitor_impact'],
            'priority' => 'low',
        ],
        'recommend' => [
            'steps' => ['analyze_user', 'fetch_trends', 'generate_recommendations', 'update_display'],
            'priority' => 'high',
        ],
        'advertise' => [
            'steps' => ['select_products', 'create_creatives', 'set_budget', 'launch_campaign'],
            'priority' => 'medium',
        ],
        'swap_model' => [
            'steps' => ['test_new_model', 'compare_performance', 'switch_traffic', 'monitor'],
            'priority' => 'low',
        ],
    ];

    public function createPlan(array $decisions): array
    {
        $plan = [
            'plan_id' => uniqid('plan_', true),
            'created_at' => now()->toDateTimeString(),
            'tasks' => [],
            'dependencies' => [],
        ];

        foreach ($decisions as $decisionType => $decisionData) {
            $decision = $decisionData['decision'] ?? 'wait';

            if ($decision === 'wait' || $decision === 'maintain' || $decision === 'hold' || $decision === 'hold_price' || $decision === 'default_recommend' || $decision === 'pause_advertising' || $decision === 'maintain_model') {
                continue;
            }

            if (isset($this->planTemplates[$decisionType])) {
                $template = $this->planTemplates[$decisionType];
                $task = $this->createTaskFromTemplate($decisionType, $template, $decisionData);
                $plan['tasks'][] = $task;
            }
        }

        $plan['dependencies'] = $this->calculateDependencies($plan['tasks']);

        Log::info('[ExecutionPlanner] Plan created', [
            'plan_id' => $plan['plan_id'],
            'task_count' => count($plan['tasks']),
        ]);

        return $plan;
    }

    public function createGoalDrivenPlan(string $goal, array $constraints = []): array
    {
        $plan = [
            'plan_id' => uniqid('goal_plan_', true),
            'goal' => $goal,
            'constraints' => $constraints,
            'created_at' => now()->toDateTimeString(),
            'tasks' => [],
            'dependencies' => [],
        ];

        $goalTasks = $this->generateTasksForGoal($goal, $constraints);
        $plan['tasks'] = $goalTasks;
        $plan['dependencies'] = $this->calculateDependencies($plan['tasks']);

        Log::info('[ExecutionPlanner] Goal-driven plan created', [
            'plan_id' => $plan['plan_id'],
            'goal' => $goal,
            'task_count' => count($plan['tasks']),
        ]);

        return $plan;
    }

    protected function createTaskFromTemplate(string $type, array $template, array $decisionData): array
    {
        return [
            'task_id' => uniqid('task_', true),
            'type' => $type,
            'steps' => $template['steps'],
            'priority' => $template['priority'],
            'decision_data' => $decisionData,
            'confidence' => $decisionData['confidence'] ?? 0.5,
            'status' => 'pending',
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function generateTasksForGoal(string $goal, array $constraints): array
    {
        $tasks = [];

        if (str_contains(strtolower($goal), 'roi') || str_contains(strtolower($goal), 'revenue')) {
            $tasks[] = $this->createTaskFromTemplate('recommend', $this->planTemplates['recommend'], ['confidence' => 0.8]);
            $tasks[] = $this->createTaskFromTemplate('advertise', $this->planTemplates['advertise'], ['confidence' => 0.7]);
            $tasks[] = $this->createTaskFromTemplate('adjust_price', $this->planTemplates['adjust_price'], ['confidence' => 0.6]);
        } elseif (str_contains(strtolower($goal), 'growth') || str_contains(strtolower($goal), 'expand')) {
            $tasks[] = $this->createTaskFromTemplate('crawl', $this->planTemplates['crawl'], ['confidence' => 0.8]);
            $tasks[] = $this->createTaskFromTemplate('generate', $this->planTemplates['generate'], ['confidence' => 0.7]);
            $tasks[] = $this->createTaskFromTemplate('list', $this->planTemplates['list'], ['confidence' => 0.6]);
        } else {
            $tasks[] = $this->createTaskFromTemplate('crawl', $this->planTemplates['crawl'], ['confidence' => 0.7]);
            $tasks[] = $this->createTaskFromTemplate('recommend', $this->planTemplates['recommend'], ['confidence' => 0.6]);
        }

        return $tasks;
    }

    protected function calculateDependencies(array $tasks): array
    {
        $dependencies = [];

        $typeOrder = [
            'crawl' => 1,
            'generate' => 2,
            'list' => 3,
            'recommend' => 4,
            'advertise' => 5,
            'adjust_price' => 6,
            'swap_model' => 7,
        ];

        usort($tasks, function ($a, $b) use ($typeOrder) {
            $orderA = $typeOrder[$a['type']] ?? 99;
            $orderB = $typeOrder[$b['type']] ?? 99;
            return $orderA <=> $orderB;
        });

        for ($i = 1; $i < count($tasks); $i++) {
            $dependencies[] = [
                'task' => $tasks[$i]['task_id'],
                'depends_on' => $tasks[$i - 1]['task_id'],
            ];
        }

        return $dependencies;
    }

    public function getPlanTemplates(): array
    {
        return $this->planTemplates;
    }

    public function registerTemplate(string $name, array $template): void
    {
        $this->planTemplates[$name] = $template;
        Log::info('[ExecutionPlanner] Template registered', ['name' => $name]);
    }
}
