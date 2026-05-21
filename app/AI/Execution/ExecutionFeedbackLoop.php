<?php

namespace App\AI\Execution;

use App\AI\Metrics\ConversionMetrics;
use App\AI\Metrics\PromptMetrics;
use App\AI\Metrics\WorkflowMetrics;
use App\AI\Metrics\ModelMetrics;
use App\AI\Evolution\EvolutionEngine;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ExecutionFeedbackLoop
{
    protected ConversionMetrics $conversionMetrics;
    protected PromptMetrics $promptMetrics;
    protected WorkflowMetrics $workflowMetrics;
    protected ModelMetrics $modelMetrics;
    protected ?EvolutionEngine $evolutionEngine;

    protected array $feedbackHistory = [];

    public function __construct(
        ConversionMetrics $conversionMetrics,
        PromptMetrics $promptMetrics,
        WorkflowMetrics $workflowMetrics,
        ModelMetrics $modelMetrics,
        ?EvolutionEngine $evolutionEngine = null
    ) {
        $this->conversionMetrics = $conversionMetrics;
        $this->promptMetrics = $promptMetrics;
        $this->workflowMetrics = $workflowMetrics;
        $this->modelMetrics = $modelMetrics;
        $this->evolutionEngine = $evolutionEngine;
    }

    public function collectFeedback(array $actions): array
    {
        $feedback = [
            'feedback_id' => uniqid('feedback_', true),
            'collected_at' => now()->toDateTimeString(),
            'actions' => $actions,
            'metrics' => [],
            'insights' => [],
        ];

        $feedback['metrics']['conversion'] = $this->conversionMetrics->collect();
        $feedback['metrics']['prompt'] = $this->promptMetrics->collect();
        $feedback['metrics']['workflow'] = $this->workflowMetrics->collect();
        $feedback['metrics']['model'] = $this->modelMetrics->collect();

        $feedback['insights'] = $this->generateInsights($feedback['metrics'], $actions);

        $this->recordFeedback($feedback);

        Log::info('[ExecutionFeedbackLoop] Feedback collected', [
            'feedback_id' => $feedback['feedback_id'],
            'action_count' => count($actions),
        ]);

        return $feedback;
    }

    public function feedBackToEvolution(array $feedback): void
    {
        if ($this->evolutionEngine === null) {
            Log::info('[ExecutionFeedbackLoop] Evolution engine not configured, skipping evolution trigger');
            return;
        }

        $this->recordUserFeedbackToMetrics($feedback);

        $evolutionResult = $this->evolutionEngine->runEvolutionCycle();

        Log::info('[ExecutionFeedbackLoop] Evolution triggered from feedback', [
            'feedback_id' => $feedback['feedback_id'],
            'evolution_result' => $evolutionResult['success'] ?? false,
        ]);
    }

    protected function recordUserFeedbackToMetrics(array $feedback): void
    {
        $actions = $feedback['actions'] ?? [];

        foreach ($actions as $action) {
            $type = $action['type'] ?? 'unknown';
            $status = $action['status'] ?? 'unknown';
            $data = $action['data'] ?? [];

            switch ($type) {
                case 'list':
                case 'shopify':
                    if (isset($data['products_listed'])) {
                        $this->conversionMetrics->recordImpression($data['products_listed']);
                    }
                    break;
                case 'recommend':
                case 'instagram':
                case 'tiktok':
                    if (isset($data['recommendations_updated'])) {
                        $this->conversionMetrics->recordImpression($data['recommendations_updated']);
                    }
                    break;
                case 'advertise':
                    if (isset($data['campaigns_launched'])) {
                        $this->conversionMetrics->recordClick($data['campaigns_launched'] * 10);
                    }
                    break;
            }
        }
    }

    protected function generateInsights(array $metrics, array $actions): array
    {
        $insights = [];

        $conversion = $metrics['conversion'] ?? [];
        $ctr = $conversion['ctr'] ?? 0;
        $cvr = $conversion['cvr'] ?? 0;
        $roi = $conversion['roi'] ?? 1;

        if ($ctr > 0.1) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'ctr',
                'message' => 'CTR is performing well above target',
                'value' => $ctr,
            ];
        } elseif ($ctr < 0.05) {
            $insights[] = [
                'type' => 'warning',
                'category' => 'ctr',
                'message' => 'CTR is below target, consider optimizing',
                'value' => $ctr,
            ];
        }

        if ($cvr > 0.05) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'cvr',
                'message' => 'Conversion rate is excellent',
                'value' => $cvr,
            ];
        }

        if ($roi > 3) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'roi',
                'message' => 'ROI is very strong, consider scaling',
                'value' => $roi,
            ];
        } elseif ($roi < 1) {
            $insights[] = [
                'type' => 'warning',
                'category' => 'roi',
                'message' => 'ROI is negative, pause paid campaigns',
                'value' => $roi,
            ];
        }

        $topPrompts = $this->promptMetrics->getTopPerforming(3);
        if (!empty($topPrompts)) {
            $insights[] = [
                'type' => 'info',
                'category' => 'prompts',
                'message' => 'Top performing prompts identified',
                'top_prompts' => array_column($topPrompts, 'id'),
            ];
        }

        $topModels = $this->modelMetrics->getTopPerforming(3);
        if (!empty($topModels)) {
            $insights[] = [
                'type' => 'info',
                'category' => 'models',
                'message' => 'Best performing models identified',
                'top_models' => array_column($topModels, 'model_id'),
            ];
        }

        $insights[] = [
            'type' => 'info',
            'category' => 'actions',
            'message' => 'Actions executed',
            'action_count' => count($actions),
        ];

        return $insights;
    }

    protected function recordFeedback(array $feedback): void
    {
        $this->feedbackHistory[] = $feedback;

        if (count($this->feedbackHistory) > 100) {
            array_shift($this->feedbackHistory);
        }

        Cache::put('execution:last_feedback', $feedback, 86400);
    }

    public function getFeedbackHistory(int $limit = 20): array
    {
        return array_slice($this->feedbackHistory, -$limit);
    }

    public function getLastFeedback(): ?array
    {
        return Cache::get('execution:last_feedback');
    }

    public function getDashboardData(): array
    {
        return [
            'feedback_count' => count($this->feedbackHistory),
            'last_feedback' => $this->getLastFeedback(),
            'recent_insights' => $this->getLastFeedback()['insights'] ?? [],
        ];
    }
}
