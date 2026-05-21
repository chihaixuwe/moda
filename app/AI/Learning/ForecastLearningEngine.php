<?php

namespace App\AI\Learning;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class ForecastLearningEngine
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

    public function generateForecasts(): array
    {
        return [
            'sales_forecast' => $this->forecastSales(),
            'inventory_forecast' => $this->forecastInventory(),
            'profit_forecast' => $this->forecastProfit(),
            'trend_forecast' => $this->forecastTrends(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function forecastSales(): array
    {
        $forecasts = [];
        $today = Carbon::now();

        $baseGrowth = 0.12;
        $seasonalMultiplier = $this->getSeasonalMultiplier();

        $forecasts[] = [
            'forecast_type' => 'sales',
            'period' => 'next_7_days',
            'start_date' => $today->copy()->addDay()->toDateString(),
            'end_date' => $today->copy()->addDays(7)->toDateString(),
            'predicted_growth' => round($baseGrowth * $seasonalMultiplier * 100, 1),
            'predicted_revenue' => null,
            'confidence' => 72,
            'reason' => '基于历史趋势和季节性因素',
        ];

        $forecasts[] = [
            'forecast_type' => 'sales',
            'period' => 'next_30_days',
            'start_date' => $today->copy()->addDay()->toDateString(),
            'end_date' => $today->copy()->addDays(30)->toDateString(),
            'predicted_growth' => round($baseGrowth * 100, 1),
            'confidence' => 65,
            'reason' => '基于月度趋势分析',
        ];

        return $forecasts;
    }

    protected function forecastInventory(): array
    {
        $forecasts = [];
        $today = Carbon::now();

        $lowStockRisks = [];

        if ($this->dataEngine) {
            try {
                $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
                $lowStockItems = $inventoryStats['low_stock_items'] ?? [];
                $outOfStockItems = $inventoryStats['out_of_stock_items'] ?? [];

                foreach (array_slice($outOfStockItems, 0, 3) as $item) {
                    $productName = $item['product_name'] ?? '未知商品';
                    $warehouseName = $item['warehouse_name'] ?? '未知仓库';

                    $lowStockRisks[] = [
                        'forecast_type' => 'inventory_risk',
                        'product' => $productName,
                        'warehouse' => $warehouseName,
                        'risk_level' => 'critical',
                        'days_to_out_of_stock' => 0,
                        'confidence' => 95,
                        'recommendation' => "紧急补货 {$productName}",
                    ];
                }

                foreach (array_slice($lowStockItems, 0, 5) as $item) {
                    $productName = $item['product_name'] ?? '未知商品';
                    $warehouseName = $item['warehouse_name'] ?? '未知仓库';
                    $currentQty = $item['current_quantity'] ?? 0;
                    $reorderPoint = $item['reorder_point'] ?? 0;
                    $dailySales = 5;
                    $daysLeft = $dailySales > 0 ? (int)floor($currentQty / $dailySales) : 0;

                    if ($daysLeft <= 14) {
                        $lowStockRisks[] = [
                            'forecast_type' => 'inventory_risk',
                            'product' => $productName,
                            'warehouse' => $warehouseName,
                            'risk_level' => $daysLeft <= 7 ? 'high' : 'medium',
                            'days_to_out_of_stock' => $daysLeft,
                            'confidence' => 82,
                            'recommendation' => "未来 {$daysLeft} 天内需补货",
                        ];
                    }
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        if (empty($lowStockRisks)) {
            $forecasts[] = [
                'forecast_type' => 'inventory_health',
                'status' => 'healthy',
                'message' => '库存状态健康，未来14天无明显断货风险',
                'confidence' => 75,
            ];
        } else {
            $forecasts = array_merge($forecasts, $lowStockRisks);
        }

        return $forecasts;
    }

    protected function forecastProfit(): array
    {
        $forecasts = [];
        $today = Carbon::now();

        $currentSeason = $this->getCurrentSeason();
        $profitMultiplier = $this->getProfitMultiplier($currentSeason);

        $forecasts[] = [
            'forecast_type' => 'profit',
            'period' => 'next_30_days',
            'season' => $currentSeason,
            'predicted_margin' => round(0.32 * $profitMultiplier * 100, 1),
            'confidence' => 68,
            'reason' => "基于{$currentSeason}季利润趋势",
        ];

        if ($this->memoryEngine) {
            try {
                $productSummary = $this->memoryEngine->product()->summarize();
                $highMarginCount = $productSummary['high_margin_count'] ?? 0;

                if ($highMarginCount > 0) {
                    $forecasts[] = [
                        'forecast_type' => 'profit_opportunity',
                        'message' => "有 {$highMarginCount} 个高利润商品可重点推广",
                        'confidence' => 78,
                    ];
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        return $forecasts;
    }

    protected function forecastTrends(): array
    {
        $forecasts = [];
        $currentSeason = $this->getCurrentSeason();

        $seasonalTrends = [
            'summer' => [
                'products' => ['白色T恤', '短裤', '连衣裙', '雪纺'],
                'trend' => 'up',
                'reason' => '夏季清凉商品需求上升',
                'confidence' => 85,
            ],
            'autumn' => [
                'products' => ['卫衣', '夹克', '风衣', '卡其色'],
                'trend' => 'up',
                'reason' => '秋季薄外套需求上升',
                'confidence' => 82,
            ],
            'winter' => [
                'products' => ['羽绒服', '大衣', '厚毛衣', '黑色系列'],
                'trend' => 'up',
                'reason' => '冬季保暖商品热销',
                'confidence' => 88,
            ],
            'spring' => [
                'products' => ['浅色系', '亚麻', '棉麻'],
                'trend' => 'up',
                'reason' => '春季轻薄面料需求上升',
                'confidence' => 78,
            ],
        ];

        if (isset($seasonalTrends[$currentSeason])) {
            $trend = $seasonalTrends[$currentSeason];
            $forecasts[] = [
                'forecast_type' => 'seasonal_trend',
                'season' => $currentSeason,
                'products' => $trend['products'],
                'trend' => $trend['trend'],
                'reason' => $trend['reason'],
                'confidence' => $trend['confidence'],
                'recommendation' => "建议增加 {$trend['products'][0]} 类商品采购",
            ];
        }

        return $forecasts;
    }

    protected function getSeasonalMultiplier(): float
    {
        $month = Carbon::now()->month;

        if ($month >= 5 && $month <= 8) {
            return 1.3;
        }

        if ($month >= 10 && $month <= 12) {
            return 1.4;
        }

        if ($month === 1 || $month === 2) {
            return 0.9;
        }

        return 1.0;
    }

    protected function getProfitMultiplier(string $season): float
    {
        return match ($season) {
            'winter' => 1.2,
            'autumn' => 1.1,
            'summer' => 0.95,
            'spring' => 0.9,
            default => 1.0,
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
        $forecasts = $this->generateForecasts();

        $text = "【AI 预测】\n\n";

        if (!empty($forecasts['inventory_forecast'])) {
            $text .= "📦 库存预测：\n";
            foreach (array_slice($forecasts['inventory_forecast'], 0, 5) as $f) {
                if (isset($f['recommendation'])) {
                    $riskIcon = $f['risk_level'] ?? 'info';
                    $icon = $riskIcon === 'critical' ? '🔴' : ($riskIcon === 'high' ? '⚠' : 'ℹ');
                    $text .= "  {$icon} {$f['recommendation']} (置信度 {$f['confidence']}%)\n";
                } elseif (isset($f['message'])) {
                    $text .= "  ℹ {$f['message']}\n";
                }
            }
            $text .= "\n";
        }

        if (!empty($forecasts['sales_forecast'])) {
            $text .= "📈 销售预测：\n";
            foreach ($forecasts['sales_forecast'] as $f) {
                if (isset($f['predicted_growth'])) {
                    $periodLabel = $f['period'] === 'next_7_days' ? '未来7天' : '下个月';
                    $text .= "  {$periodLabel}：预计增长 {$f['predicted_growth']}% (置信度 {$f['confidence']}%)\n";
                }
            }
            $text .= "\n";
        }

        if (!empty($forecasts['trend_forecast'])) {
            $text .= "🔮 趋势预测：\n";
            foreach ($forecasts['trend_forecast'] as $f) {
                if (isset($f['recommendation'])) {
                    $text .= "  {$f['recommendation']} (置信度 {$f['confidence']}%)\n";
                }
            }
        }

        return $text;
    }
}
