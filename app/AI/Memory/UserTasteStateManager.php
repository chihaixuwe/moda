<?php

namespace App\AI\Memory;

use App\AI\Graph\KnowledgeGraphEngine;
use App\AI\Graph\GraphMemoryEngine;
use Illuminate\Support\Facades\Log;

/**
 * 用户品味状态管理器
 * 负责将用户偏好（极简风、黑白灰等）写入 Graph Memory
 */
class UserTasteStateManager
{
    protected KnowledgeGraphEngine $knowledgeGraph;
    protected GraphMemoryEngine $graphMemory;

    public function __construct(KnowledgeGraphEngine $knowledgeGraph, GraphMemoryEngine $graphMemory)
    {
        $this->knowledgeGraph = $knowledgeGraph;
        $this->graphMemory = $graphMemory;
    }

    /**
     * 从对话中提取并存储用户品味
     */
    public function extractAndStoreFromMessage(string $userId, string $message): array
    {
        $extractedTastes = $this->extractTastes($message);
        
        if (empty($extractedTastes)) {
            return ['status' => 'no_tastes_found', 'message' => $message];
        }

        $storeResult = $this->storeTastes($userId, $extractedTastes);

        Log::info('[UserTasteStateManager] Stored user tastes', [
            'user_id' => $userId,
            'tastes' => $extractedTastes,
            'result' => $storeResult,
        ]);

        return $storeResult;
    }

    /**
     * 从消息中提取品味关键词
     */
    protected function extractTastes(string $message): array
    {
        $tasteKeywords = [
            'style' => [
                '极简' => 'minimal',
                '最小化' => 'minimal',
                '简约' => 'minimal',
                '街头' => 'streetwear',
                '街头风' => 'streetwear',
                '优雅' => 'elegant',
                '高级感' => 'elegant',
                '科技感' => 'techwear',
                '未来' => 'techwear',
                '前卫' => 'avant_garde',
                '复古' => 'classic',
                '经典' => 'classic',
            ],
            'color' => [
                '黑白灰' => ['black', 'white', 'gray'],
                '黑色' => 'black',
                '白色' => 'white',
                '灰色' => 'gray',
                '暗黑' => ['black', 'dark_gray'],
                '彩色' => 'colorful',
                '素色' => 'neutral',
                '中性色' => 'neutral',
                '高级灰' => 'gray',
            ],
            'occasion' => [
                '工作' => 'work',
                '上班' => 'work',
                '休闲' => 'casual',
                '日常' => 'casual',
                '聚会' => 'party',
                '约会' => 'date',
                '正式' => 'formal',
                '周末' => 'weekend',
            ],
            'season' => [
                '春季' => 'spring',
                '夏季' => 'summer',
                '秋季' => 'autumn',
                '冬季' => 'winter',
            ],
        ];

        $extracted = [
            'styles' => [],
            'colors' => [],
            'occasions' => [],
            'seasons' => [],
        ];

        // 提取风格
        foreach ($tasteKeywords['style'] as $keyword => $style) {
            if (stripos($message, $keyword) !== false) {
                $extracted['styles'][] = $style;
            }
        }

        // 提取颜色
        foreach ($tasteKeywords['color'] as $keyword => $color) {
            if (stripos($message, $keyword) !== false) {
                if (is_array($color)) {
                    $extracted['colors'] = array_merge($extracted['colors'], $color);
                } else {
                    $extracted['colors'][] = $color;
                }
            }
        }

        // 提取场景
        foreach ($tasteKeywords['occasion'] as $keyword => $occasion) {
            if (stripos($message, $keyword) !== false) {
                $extracted['occasions'][] = $occasion;
            }
        }

        // 提取季节
        foreach ($tasteKeywords['season'] as $keyword => $season) {
            if (stripos($message, $keyword) !== false) {
                $extracted['seasons'][] = $season;
            }
        }

        // 去重
        return [
            'styles' => array_unique($extracted['styles']),
            'colors' => array_unique($extracted['colors']),
            'occasions' => array_unique($extracted['occasions']),
            'seasons' => array_unique($extracted['seasons']),
        ];
    }

    /**
     * 将品味存储到图形数据库
     */
    protected function storeTastes(string $userId, array $tastes): array
    {
        $results = [];

        // 确保用户节点存在
        $this->knowledgeGraph->createEntity('user', $userId, [
            'type' => 'user',
            'created_at' => now()->toDateTimeString(),
        ]);

        // 存储风格偏好
        foreach ($tastes['styles'] as $style) {
            $styleId = 'style_' . $style;
            $this->knowledgeGraph->createEntity('style', $styleId, [
                'name' => $style,
                'type' => 'style',
            ]);

            $this->knowledgeGraph->relateEntities('user', $userId, 'prefers_style', 'style', $styleId, [
                'weight' => 0.95,
                'extracted_at' => now()->toDateTimeString(),
                'from_message' => true,
            ]);

            $results['stored_styles'][] = $style;
        }

        // 存储颜色偏好
        foreach ($tastes['colors'] as $color) {
            $colorId = 'color_' . $color;
            $this->knowledgeGraph->createEntity('color', $colorId, [
                'name' => $color,
                'type' => 'color',
            ]);

            $this->knowledgeGraph->relateEntities('user', $userId, 'prefers_color', 'color', $colorId, [
                'weight' => 0.9,
                'extracted_at' => now()->toDateTimeString(),
                'from_message' => true,
            ]);

            $results['stored_colors'][] = $color;
        }

        // 存储场景偏好
        foreach ($tastes['occasions'] as $occasion) {
            $occasionId = 'occasion_' . $occasion;
            $this->knowledgeGraph->createEntity('occasion', $occasionId, [
                'name' => $occasion,
                'type' => 'occasion',
            ]);

            $this->knowledgeGraph->relateEntities('user', $userId, 'prefers_occasion', 'occasion', $occasionId, [
                'weight' => 0.85,
                'extracted_at' => now()->toDateTimeString(),
                'from_message' => true,
            ]);

            $results['stored_occasions'][] = $occasion;
        }

        // 存储季节偏好
        foreach ($tastes['seasons'] as $season) {
            $seasonId = 'season_' . $season;
            $this->knowledgeGraph->createEntity('season', $seasonId, [
                'name' => $season,
                'type' => 'season',
            ]);

            $this->knowledgeGraph->relateEntities('user', $userId, 'prefers_season', 'season', $seasonId, [
                'weight' => 0.8,
                'extracted_at' => now()->toDateTimeString(),
                'from_message' => true,
            ]);

            $results['stored_seasons'][] = $season;
        }

        return [
            'status' => 'success',
            'user_id' => $userId,
            'stored_tastes' => $results,
            'total_stored' => array_sum(array_map('count', $results)),
        ];
    }

    /**
     * 获取用户的完整品味状态
     */
    public function getUserTasteState(string $userId): array
    {
        // 这里可以从图形数据库查询用户的所有关系
        return [
            'user_id' => $userId,
            'preferred_styles' => $this->getRelatedEntities($userId, 'prefers_style'),
            'preferred_colors' => $this->getRelatedEntities($userId, 'prefers_color'),
            'preferred_occasions' => $this->getRelatedEntities($userId, 'prefers_occasion'),
            'preferred_seasons' => $this->getRelatedEntities($userId, 'prefers_season'),
        ];
    }

    /**
     * 获取用户相关的实体
     */
    protected function getRelatedEntities(string $userId, string $relationshipType): array
    {
        // 这里应该查询图形数据库，获取所有指定关系的实体
        // 现在返回空数组作为示例
        return [];
    }

    /**
     * 更新用户品味权重（基于反馈）
     */
    public function updateTasteWeight(string $userId, string $tasteType, string $tasteValue, float $newWeight): array
    {
        $entityId = $tasteType . '_' . $tasteValue;
        
        // 更新关系权重
        $this->knowledgeGraph->relateEntities('user', $userId, 'prefers_' . $tasteType, $tasteType, $entityId, [
            'weight' => $newWeight,
            'updated_at' => now()->toDateTimeString(),
        ]);

        Log::info('[UserTasteStateManager] Updated taste weight', [
            'user_id' => $userId,
            'taste_type' => $tasteType,
            'taste_value' => $tasteValue,
            'weight' => $newWeight,
        ]);

        return ['status' => 'success', 'updated' => true];
    }
}
