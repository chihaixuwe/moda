<?php

namespace App\AI\Routing;

class ContextRouter
{
    public function resolveContext(array $context): array
    {
        return [
            'user_priority' => $this->userPriority($context),
            'trend_priority' => $this->trendPriority($context),
            'inventory_priority' => $this->inventoryPriority($context),
            'weather_context' => $context['weather'] ?? 'clear',
            'geo_context' => $context['geo'] ?? 'global',
            'social_context' => $context['social_sentiment'] ?? 'neutral',
        ];
    }

    protected function userPriority(array $context): string
    {
        if (!empty($context['user_segment']) && $context['user_segment'] === 'vip') {
            return 'high';
        }

        return 'normal';
    }

    protected function trendPriority(array $context): string
    {
        if (!empty($context['trend_signal']) && $context['trend_signal']['momentum'] >= 0.7) {
            return 'high';
        }

        return 'medium';
    }

    protected function inventoryPriority(array $context): string
    {
        if (!empty($context['inventory_pressure']) && $context['inventory_pressure'] === 'urgent') {
            return 'high';
        }

        return 'normal';
    }
}
