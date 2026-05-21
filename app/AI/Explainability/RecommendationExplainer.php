<?php

namespace App\AI\Explainability;

use App\AI\Graph\KnowledgeGraphEngine;
use App\AI\Memory\UserTasteStateManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 推荐解释器
 * 提供为什么推荐某一套衣服的详细理由
 */
class RecommendationExplainer
{
    protected KnowledgeGraphEngine $knowledgeGraph;
    protected UserTasteStateManager $tasteManager;

    public function __construct(KnowledgeGraphEngine $knowledgeGraph, UserTasteStateManager $tasteManager)
    {
        $this->knowledgeGraph = $knowledgeGraph;
        $this->tasteManager = $tasteManager;
    }

    /**
     * 生成推荐的解释
     */
    public function explainRecommendation(string $userId, array $recommendation, array $context = []): array
    {
        $reasons = [];

        // 1. 用户偏好匹配
        $tasteReasons = $this->analyzeUserTasteMatch($userId, $recommendation);
        if (!empty($tasteReasons)) {
            $reasons['user_preferences'] = $tasteReasons;
        }

        // 2. 浏览历史分析
        $browsingReasons = $this->analyzeBrowsingHistory($userId, $recommendation);
        if (!empty($browsingReasons)) {
            $reasons['browsing_history'] = $browsingReasons;
        }

        // 3. 天气和季节匹配
        $weatherReasons = $this->analyzeWeatherMatch($recommendation, $context);
        if (!empty($weatherReasons)) {
            $reasons['weather_and_season'] = $weatherReasons;
        }

        // 4. 相似用户偏好
        $similarUsersReasons = $this->analyzeSimilarUsersPreferences($userId, $recommendation);
        if (!empty($similarUsersReasons)) {
            $reasons['similar_users'] = $similarUsersReasons;
        }

        // 5. 趋势信号
        $trendReasons = $this->analyzeTrendSignals($recommendation, $context);
        if (!empty($trendReasons)) {
            $reasons['trend_signals'] = $trendReasons;
        }

        // 6. 搭配兼容性
        $compatibilityReasons = $this->analyzeCompatibility($recommendation);
        if (!empty($compatibilityReasons)) {
            $reasons['compatibility'] = $compatibilityReasons;
        }

        // 生成总体解释文案
        $explanation = $this->generateExplanationText($reasons, $recommendation);

        return [
            'recommendation_id' => $recommendation['id'] ?? uniqid('rec_'),
            'outfit' => $recommendation,
            'reasons' => $reasons,
            'explanation' => $explanation,
            'confidence_breakdown' => $this->calculateConfidenceBreakdown($reasons),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * 分析用户偏好匹配
     */
    protected function analyzeUserTasteMatch(string $userId, array $recommendation): array
    {
        $reasons = [];

        // 从 Graph Memory 获取用户偏好
        $userTasteState = $this->tasteManager->getUserTasteState($userId);

        // 检查风格匹配
        if (!empty($userTasteState['preferred_styles'])) {
            $recommendedStyle = $recommendation['style'] ?? null;
            foreach ($userTasteState['preferred_styles'] as $style) {
                if (strtolower($style) === strtolower($recommendedStyle)) {
                    $reasons[] = [
                        'type' => 'style_match',
                        'message' => "用户偏好 {$style} 风格",
                        'weight' => 0.8,
                    ];
                    break;
                }
            }
        }

        // 检查颜色匹配
        if (!empty($userTasteState['preferred_colors'])) {
            $recommendedColor = $recommendation['color_palette'][0] ?? null;
            foreach ($userTasteState['preferred_colors'] as $color) {
                if (strpos($recommendedColor, $color) !== false) {
                    $reasons[] = [
                        'type' => 'color_match',
                        'message' => "用户最近喜欢 {$color} 颜色",
                        'weight' => 0.7,
                    ];
                    break;
                }
            }
        }

        return $reasons;
    }

    /**
     * 分析浏览历史
     */
    protected function analyzeBrowsingHistory(string $userId, array $recommendation): array
    {
        $reasons = [];

        // 检查用户最近浏览的衣服类型
        // 这里应该从数据库查询用户的浏览历史
        $recentlyViewed = [
            'tops' => ['basic_shirt', 'sweater'],
            'styles' => ['minimal', 'elegant'],
        ];

        $recommendedTop = $recommendation['top'] ?? null;
        if (in_array('sweater', $recentlyViewed['tops'])) {
            $reasons[] = [
                'type' => 'browsing_history',
                'message' => '用户最近浏览过类似的针织衣物',
                'weight' => 0.6,
            ];
        }

        return $reasons;
    }

    /**
     * 分析天气和季节匹配
     */
    protected function analyzeWeatherMatch(array $recommendation, array $context): array
    {
        $reasons = [];

        $season = $context['season'] ?? $this->getCurrentSeason();
        $temperature = $context['temperature'] ?? 20;

        $recommendedSeason = $recommendation['season'] ?? null;
        if ($season === $recommendedSeason) {
            $reasons[] = [
                'type' => 'season_match',
                'message' => "当前是 {$season}，推荐的衣服适合此季节",
                'weight' => 0.9,
            ];
        }

        // 根据温度推荐
        if ($temperature < 15 && isset($recommendation['outerwear'])) {
            $reasons[] = [
                'type' => 'temperature_match',
                'message' => "当前温度 {$temperature}°C，推荐穿外套",
                'weight' => 0.85,
            ];
        }

        return $reasons;
    }

    /**
     * 分析相似用户偏好
     */
    protected function analyzeSimilarUsersPreferences(string $userId, array $recommendation): array
    {
        $reasons = [];

        // 从图形数据库查询相似用户
        // 这里应该实现协同过滤逻辑
        $similarUsersCount = 3; // 示例：找到 3 个相似用户

        if ($similarUsersCount > 0) {
            $reasons[] = [
                'type' => 'similar_users',
                'message' => "{$similarUsersCount} 个品味相似的用户也喜欢这种风格",
                'weight' => 0.65,
            ];
        }

        return $reasons;
    }

    /**
     * 分析趋势信号
     */
    protected function analyzeTrendSignals(array $recommendation, array $context): array
    {
        $reasons = [];

        $trendSignal = $context['trend_signal'] ?? null;
        if (!empty($trendSignal)) {
            $trendName = $trendSignal['name'] ?? 'unknown';
            $momentum = $trendSignal['momentum'] ?? 0;

            if ($momentum > 0.7) {
                $reasons[] = [
                    'type' => 'trend_signal',
                    'message' => "'{$trendName}' 是当前热门趋势（热度: " . round($momentum * 100) . "%）",
                    'weight' => 0.75,
                ];
            }
        }

        return $reasons;
    }

    /**
     * 分析搭配兼容性
     */
    protected function analyzeCompatibility(array $recommendation): array
    {
        $reasons = [];

        // 检查衣服之间的搭配兼容性
        $colors = $recommendation['color_palette'] ?? [];
        if (count(array_unique($colors)) === 1) {
            $reasons[] = [
                'type' => 'color_coordination',
                'message' => '颜色统一，显得整体和谐',
                'weight' => 0.7,
            ];
        } elseif (count(array_unique($colors)) === 2) {
            $reasons[] = [
                'type' => 'color_coordination',
                'message' => '双色搭配，经典又不失设计感',
                'weight' => 0.75,
            ];
        }

        // 检查风格统一性
        if (!empty($recommendation['style'])) {
            $reasons[] = [
                'type' => 'style_coordination',
                'message' => "整体风格统一，展现 {$recommendation['style']} 美学",
                'weight' => 0.8,
            ];
        }

        return $reasons;
    }

    /**
     * 生成解释文案
     */
    protected function generateExplanationText(array $reasons, array $recommendation): string
    {
        $lines = [];
        $lines[] = "✨ 为什么推荐这套穿搭：\n";

        // 按权重排序原因
        $sortedReasons = [];
        foreach ($reasons as $category => $categoryReasons) {
            foreach ($categoryReasons as $reason) {
                $sortedReasons[] = array_merge(['category' => $category], $reason);
            }
        }

        usort($sortedReasons, function ($a, $b) {
            return $b['weight'] <=> $a['weight'];
        });

        // 生成文案
        foreach (array_slice($sortedReasons, 0, 5) as $reason) {
            $message = $reason['message'] ?? '';
            $weight = round($reason['weight'] * 100);
            $lines[] = "• {$message} ({$weight}%)";
        }

        return implode("\n", $lines);
    }

    /**
     * 计算置信度分解
     */
    protected function calculateConfidenceBreakdown(array $reasons): array
    {
        $breakdown = [];
        $totalWeight = 0;
        $totalReasons = 0;

        foreach ($reasons as $category => $categoryReasons) {
            $categoryWeight = 0;
            foreach ($categoryReasons as $reason) {
                $categoryWeight += $reason['weight'] ?? 0;
                $totalReasons++;
            }
            $totalWeight += $categoryWeight;
            $breakdown[$category] = [
                'count' => count($categoryReasons),
                'average_weight' => count($categoryReasons) > 0 ? $categoryWeight / count($categoryReasons) : 0,
            ];
        }

        // 计算总体置信度
        $overallConfidence = $totalReasons > 0 ? $totalWeight / ($totalReasons * 1.0) : 0;

        return [
            'overall_confidence' => min(0.99, max(0.1, $overallConfidence)),
            'by_category' => $breakdown,
            'reason_count' => $totalReasons,
        ];
    }

    /**
     * 获取当前季节
     */
    protected function getCurrentSeason(): string
    {
        $month = (int)now()->format('m');

        if ($month >= 3 && $month <= 5) {
            return 'spring';
        } elseif ($month >= 6 && $month <= 8) {
            return 'summer';
        } elseif ($month >= 9 && $month <= 11) {
            return 'autumn';
        } else {
            return 'winter';
        }
    }
}
