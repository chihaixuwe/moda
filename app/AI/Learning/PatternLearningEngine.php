<?php

namespace App\AI\Learning;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PatternLearningEngine
{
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

    public function learnPatterns(): array
    {
        return [
            'seasonal_patterns' => $this->learnSeasonalPatterns(),
            'weekly_patterns' => $this->learnWeeklyPatterns(),
            'product_patterns' => $this->learnProductPatterns(),
            'profit_patterns' => $this->learnProfitPatterns(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function learnSeasonalPatterns(): array
    {
        $patterns = [];
        $currentMonth = Carbon::now()->month;

        $seasonalProducts = [
            ['month' => 5, 'products' => ['白色T恤', '浅色系', '亚麻类'], 'trend' => 'up', 'reason' => '夏季清凉商品热销'],
            ['month' => 6, 'products' => ['短裤', '连衣裙', '雪纺'], 'trend' => 'up', 'reason' => '夏季服装销量暴涨'],
            ['month' => 9, 'products' => ['卫衣', '夹克', '风衣'], 'trend' => 'up', 'reason' => '秋季薄外套需求上升'],
            ['month' => 11, 'products' => ['羽绒服', '大衣', '厚毛衣'], 'trend' => 'up', 'reason' => '冬季保暖商品热销'],
            ['month' => 1, 'products' => ['红色系列', '新年装'], 'trend' => 'up', 'reason' => '春节前女装/红色商品上涨'],
        ];

        foreach ($seasonalProducts as $pattern) {
            if ($pattern['month'] === $currentMonth) {
                $patterns[] = [
                    'pattern_type' => 'seasonal',
                    'month' => $pattern['month'],
                    'month_name' => Carbon::create(null, $pattern['month'])->monthName,
                    'products' => $pattern['products'],
                    'trend' => $pattern['trend'],
                    'confidence' => 85,
                    'reason' => $pattern['reason'],
                    'actionable' => true,
                    'recommendation' => "建议增加 {$pattern['products'][0]} 类商品采购",
                ];
            }
        }

        if (empty($patterns)) {
            $patterns[] = [
                'pattern_type' => 'seasonal',
                'message' => '当前季节无明确历史趋势数据，建议保守采购',
                'confidence' => 50,
            ];
        }

        return $patterns;
    }

    protected function learnWeeklyPatterns(): array
    {
        $patterns = [];

        $weeklyPatterns = [
            ['day' => 1, 'day_name' => '周一', 'behavior' => '批发订单增加', 'reason' => '客户周一补货', 'confidence' => 78],
            ['day' => 2, 'day_name' => '周二', 'behavior' => '补货高峰', 'reason' => '门店周二补货', 'confidence' => 72],
            ['day' => 5, 'day_name' => '周五', 'behavior' => '周末备货', 'reason' => '周五为周末备货', 'confidence' => 68],
        ];

        $currentDay = Carbon::now()->dayOfWeek;

        foreach ($weeklyPatterns as $pattern) {
            if ($pattern['day'] === $currentDay) {
                $patterns[] = [
                    'pattern_type' => 'weekly',
                    'day' => $pattern['day'],
                    'day_name' => $pattern['day_name'],
                    'behavior' => $pattern['behavior'],
                    'reason' => $pattern['reason'],
                    'confidence' => $pattern['confidence'],
                    'actionable' => true,
                    'recommendation' => '建议今日提前准备库存',
                ];
            }
        }

        return $patterns;
    }

    protected function learnProductPatterns(): array
    {
        $patterns = [];

        if ($this->memoryEngine) {
            try {
                $productSummary = $this->memoryEngine->product()->summarize();
                $hotSellers = $productSummary['hot_sellers_count'] ?? 0;
                $highMarginCount = $productSummary['high_margin_count'] ?? 0;

                if ($hotSellers > 0) {
                    $patterns[] = [
                        'pattern_type' => 'product',
                        'pattern' => 'hot_seller_continuity',
                        'description' => "发现 {$hotSellers} 个热销商品，建议保持库存充足",
                        'confidence' => 82,
                    ];
                }

                if ($highMarginCount > 0) {
                    $patterns[] = [
                        'pattern_type' => 'product',
                        'pattern' => 'high_margin_focus',
                        'description' => "{$highMarginCount} 个高利润商品，建议优先采购",
                        'confidence' => 88,
                    ];
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        $defaultPatterns = [
            [
                'pattern_type' => 'product',
                'pattern' => 'color_trend',
                'description' => '黑白灰经典色需求稳定',
                'confidence' => 85,
            ],
            [
                'pattern_type' => 'product',
                'pattern' => 'size_trend',
                'description' => 'M/L码通常是主力尺码',
                'confidence' => 78,
            ],
        ];

        return array_merge($patterns, $defaultPatterns);
    }

    protected function learnProfitPatterns(): array
    {
        $patterns = [];

        $profitPatterns = [
            [
                'pattern_type' => 'profit',
                'pattern' => 'winter_high_margin',
                'season' => 'winter',
                'description' => '冬季黑色卫衣/厚外套利润最高',
                'confidence' => 88,
                'recommendation' => '冬季重点推广高利润商品',
            ],
            [
                'pattern_type' => 'profit',
                'pattern' => 'summer_volume',
                'season' => 'summer',
                'description' => '夏季T恤/短裤薄利多销',
                'confidence' => 75,
                'recommendation' => '夏季走量策略',
            ],
        ];

        $currentSeason = $this->getCurrentSeason();

        foreach ($profitPatterns as $pattern) {
            if (isset($pattern['season']) && $pattern['season'] === $currentSeason) {
                $pattern['actionable'] = true;
                $patterns[] = $pattern;
            }
        }

        if (empty($patterns)) {
            $patterns[] = [
                'pattern_type' => 'profit',
                'message' => '当前季节无明确利润趋势',
                'confidence' => 50,
            ];
        }

        return $patterns;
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
        $patterns = $this->learnPatterns();

        $text = "【企业规律学习】\n\n";

        if (!empty($patterns['seasonal_patterns'])) {
            $text .= "🗓️ 季节性趋势：\n";
            foreach ($patterns['seasonal_patterns'] as $p) {
                if (isset($p['recommendation'])) {
                    $text .= "  • {$p['recommendation']} (置信度 {$p['confidence']}%)\n";
                }
            }
            $text .= "\n";
        }

        if (!empty($patterns['weekly_patterns'])) {
            $text .= "📅 周规律：\n";
            foreach ($patterns['weekly_patterns'] as $p) {
                $text .= "  • {$p['day_name']}：{$p['behavior']} (置信度 {$p['confidence']}%)\n";
            }
            $text .= "\n";
        }

        if (!empty($patterns['product_patterns'])) {
            $text .= "👕 商品规律：\n";
            foreach (array_slice($patterns['product_patterns'], 0, 3) as $p) {
                $text .= "  • {$p['description']} (置信度 {$p['confidence']}%)\n";
            }
            $text .= "\n";
        }

        return $text;
    }
}
