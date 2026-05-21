<?php

namespace App\AI\Routing;

use App\AI\Infrastructure\InferenceRouter as CoreInferenceRouter;

class InferenceRouter
{
    protected CoreInferenceRouter $coreRouter;

    public function __construct(CoreInferenceRouter $coreRouter)
    {
        $this->coreRouter = $coreRouter;
    }

    public function routeTask(string $taskType, array $context = [], ?string $preferredProvider = null): array
    {
        $core = $this->coreRouter->route($taskType, $context, $preferredProvider);

        $dynamic = [];
        if (!empty($context['weather'])) {
            $dynamic['weather_adjustment'] = $context['weather'] === 'rainy' ? 'favor_waterproof' : 'favor_breathable';
        }

        if (!empty($context['social_sentiment'])) {
            $dynamic['social_sentiment'] = $context['social_sentiment'];
        }

        return array_merge($core, [
            'context_summary' => $this->summarizeContext($context),
            'dynamic_adjustments' => $dynamic,
        ]);
    }

    protected function summarizeContext(array $context): array
    {
        return [
            'user_segment' => $context['user_segment'] ?? 'general',
            'trend_signal' => $context['trend_signal'] ?? null,
            'inventory_pressure' => $context['inventory_pressure'] ?? 'normal',
            'local_conditions' => [
                'weather' => $context['weather'] ?? null,
                'geo' => $context['geo'] ?? null,
            ],
        ];
    }
}
