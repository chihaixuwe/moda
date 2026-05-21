<?php

namespace App\AI\Learning;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;
use App\AI\Learning\ReinforcementLearningBridge;
use Carbon\Carbon;

class StrategyLearningEngine
{
    public const STRATEGY_HIGH_TURNOVER = 'high_turnover';
    public const STRATEGY_HIGH_MARGIN = 'high_margin';
    public const STRATEGY_BALANCED = 'balanced';
    public const STRATEGY_CONSERVATIVE = 'conservative';

    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
    }

    public static function make(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null
    ): self {
        return new self($tenantId, $dataEngine, $memoryEngine);
    }

    public function learnStrategy(): array
    {
        $strategy = $this->determineCurrentStrategy();
        $state = $this->buildCurrentState();
        $rl = ReinforcementLearningBridge::make((string)($this->tenantId ?? 'tenant_default'));
        $actions = array_keys($strategy['scores']);
        $recommendedAction = $rl->selectAction($state, $actions);
        $reward = $rl->calculateReward($this->buildRewardMetrics($strategy));
        $nextState = $state;

        $rl->update($state, $recommendedAction, $reward, $nextState);

        return [
            'current_strategy' => $strategy,
            'strategy_dimensions' => $this->getStrategyDimensions(),
            'recommended_adjustments' => $this->getRecommendedAdjustments(),
            'reinforcement_learning' => [
                'recommended_action' => $recommendedAction,
                'reward' => $reward,
                'state_signature' => md5(json_encode($state)),
                'status' => $rl->getState(),
            ],
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function buildCurrentState(): array
    {
        $state = [
            'month' => Carbon::now()->month,
            'weekday' => Carbon::now()->dayOfWeek,
            'budget_pressure' => 0.5,
            'inventory_health' => 0.7,
            'customer_demand' => 0.6,
        ];

        if ($this->memoryEngine) {
            try {
                $productSummary = $this->memoryEngine->product()->summarize();
                $state['inventory_health'] = $productSummary['inventory_health_score'] ?? $state['inventory_health'];
                $state['customer_demand'] = $productSummary['demand_signal'] ?? $state['customer_demand'];
            } catch (\Throwable $e) {
                // keep default state
            }
        }

        return $state;
    }

    protected function buildRewardMetrics(array $strategy): array
    {
        return [
            'capital_turnover_rate' => $this->mapStrategyScore($strategy['scores'][self::STRATEGY_HIGH_TURNOVER] ?? 0),
            'profit_margin' => $this->mapStrategyScore($strategy['scores'][self::STRATEGY_HIGH_MARGIN] ?? 0),
            'supply_chain_risk' => 1 - $this->mapStrategyScore($strategy['scores'][self::STRATEGY_CONSERVATIVE] ?? 0),
            'cash_reserve_level' => 0.2,
        ];
    }

    protected function mapStrategyScore(float $value): float
    {
        return max(0.0, min(1.0, $value / 100));
    }

    protected function determineCurrentStrategy(): array
    {
        $scores = [
            self::STRATEGY_HIGH_TURNOVER => 0,
            self::STRATEGY_HIGH_MARGIN => 0,
            self::STRATEGY_BALANCED => 0,
            self::STRATEGY_CONSERVATIVE => 0,
        ];

        if ($this->memoryEngine) {
            try {
                $productSummary = $this->memoryEngine->product()->summarize();
                $highMarginCount = $productSummary['high_margin_count'] ?? 0;
                $hotSellers = $productSummary['hot_sellers_count'] ?? 0;

                if ($highMarginCount > $hotSellers) {
                    $scores[self::STRATEGY_HIGH_MARGIN] += 30;
                }

                if ($hotSellers > $highMarginCount) {
                    $scores[self::STRATEGY_HIGH_TURNOVER] += 30;
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        $scores[self::STRATEGY_BALANCED] += 40;
        $scores[self::STRATEGY_CONSERVATIVE] += 30;

        arsort($scores);

        $topStrategy = array_key_first($scores);
        $confidence = $scores[$topStrategy];

        return [
            'strategy' => $topStrategy,
            'strategy_label' => $this->getStrategyLabel($topStrategy),
            'confidence' => min(85, $confidence),
            'scores' => $scores,
        ];
    }

    protected function getStrategyDimensions(): array
    {
        return [
            'turnover_vs_margin' => [
                'dimension' => '周转 vs 利润',
                'current_position' => 'balanced',
                'description' => '平衡高周转和高利润',
                'recommendation' => '当前策略合适',
            ],
            'wholesale_vs_retail' => [
                'dimension' => '批发 vs 零售',
                'current_position' => 'wholesale_focus',
                'description' => '以批发客户为主',
                'recommendation' => '继续深耕批发市场',
            ],
            'risk_vs_reward' => [
                'dimension' => '风险 vs 收益',
                'current_position' => 'moderate',
                'description' => '中等风险偏好',
                'recommendation' => '保持当前风险水平',
            ],
            'inventory_aggressiveness' => [
                'dimension' => '库存激进程度',
                'current_position' => 'conservative',
                'description' => '保守库存策略',
                'recommendation' => '适度增加热销商品库存',
            ],
        ];
    }

    protected function getRecommendedAdjustments(): array
    {
        $adjustments = [];
        $currentSeason = $this->getCurrentSeason();

        $seasonalAdjustments = [
            'summer' => [
                'adjustment_type' => 'seasonal',
                'title' => '夏季策略调整',
                'description' => '夏季应侧重走量策略',
                'recommendation' => '增加T恤/短裤等薄利多销商品',
                'priority' => 'high',
            ],
            'winter' => [
                'adjustment_type' => 'seasonal',
                'title' => '冬季策略调整',
                'description' => '冬季应侧重高利润策略',
                'recommendation' => '增加羽绒服/大衣等高利润商品',
                'priority' => 'high',
            ],
        ];

        if (isset($seasonalAdjustments[$currentSeason])) {
            $adjustments[] = $seasonalAdjustments[$currentSeason];
        }

        $defaultAdjustments = [
            [
                'adjustment_type' => 'inventory',
                'title' => '库存策略优化',
                'description' => '平衡库存水平，避免断货和积压',
                'recommendation' => '使用安全库存公式，设置合理补货点',
                'priority' => 'medium',
            ],
            [
                'adjustment_type' => 'supplier',
                'title' => '供应商策略',
                'description' => '建立稳定的供应链体系',
                'recommendation' => '核心商品保持2-3个备选供应商',
                'priority' => 'medium',
            ],
        ];

        return array_merge($adjustments, $defaultAdjustments);
    }

    protected function getStrategyLabel(string $strategy): string
    {
        return match ($strategy) {
            self::STRATEGY_HIGH_TURNOVER => '高周转策略',
            self::STRATEGY_HIGH_MARGIN => '高利润策略',
            self::STRATEGY_BALANCED => '平衡策略',
            self::STRATEGY_CONSERVATIVE => '保守策略',
            default => '未知策略',
        };
    }

    protected function getCurrentSeason(): string
    {
        $month = Carbon::now()->month;

        if ($month >= 3 && $month <= 5) {
            return 'spring';
        }

        if ($month >= 6 && $month <= 8) {
            return 'summer';
        }

        if ($month >= 9 && $month <= 11) {
            return 'autumn';
        }

        return 'winter';
    }

    public function toText(): string
    {
        $strategy = $this->learnStrategy();

        $text = "【AI 经营策略学习】\n\n";

        $text .= "🎯 当前策略：{$strategy['current_strategy']['strategy_label']} (置信度 {$strategy['current_strategy']['confidence']}%)\n\n";

        $text .= "📋 策略维度：\n";
        foreach ($strategy['strategy_dimensions'] as $dim) {
            $text .= "  • {$dim['dimension']}：{$dim['description']}\n";
            $text .= "    建议：{$dim['recommendation']}\n";
        }

        $text .= "\n💡 策略建议：\n";
        foreach (array_slice($strategy['recommended_adjustments'], 0, 3) as $adj) {
            $priorityIcon = $adj['priority'] === 'high' ? '🔴' : '🟡';
            $text .= "  {$priorityIcon} {$adj['title']}：{$adj['recommendation']}\n";
        }

        return $text;
    }
}
