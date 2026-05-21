<?php

namespace App\Runtime;

/**
 * IntentParser - 统一的意图解析器
 *
 * 解析用户消息为标准化的意图结构
 */
class IntentParser
{
    public function parse(string $message, array $meta = []): array
    {
        $lower = strtolower($message);

        if (str_contains($lower, '裙') || str_contains($lower, 'dress')) {
            return [
                'intent' => 'fashion.search',
                'entities' => ['category' => 'dress'],
                'confidence' => 0.6,
            ];
        }

        if (str_contains($lower, 'workflow') || str_contains($lower, '工作流')) {
            return [
                'intent' => 'workflow.run',
                'entities' => [],
                'confidence' => 0.7,
            ];
        }

        if (str_contains($lower, 'agent') || str_contains($lower, '代理')) {
            return [
                'intent' => 'agent.run',
                'entities' => [],
                'confidence' => 0.7,
            ];
        }

        if (str_contains($lower, 'inventory') || str_contains($lower, '库存')) {
            return [
                'intent' => 'inventory.forecast',
                'entities' => [],
                'confidence' => 0.7,
            ];
        }

        if (str_contains($lower, 'trend') || str_contains($lower, '趋势')) {
            return [
                'intent' => 'trend.discover',
                'entities' => [],
                'confidence' => 0.7,
            ];
        }

        return [
            'intent' => 'chat.general',
            'entities' => [],
            'confidence' => 0.4,
        ];
    }
}
