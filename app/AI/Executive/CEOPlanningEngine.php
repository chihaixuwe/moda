<?php

namespace App\AI\Executive;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class CEOPlanningEngine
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

    public function generateStrategicPlan(): array
    {
        $seasonalPlan = $this->generateSeasonalPlan();
        $inventoryPlan = $this->generateInventoryPlan();
        $purchasePlan = $this->generatePurchasePlan();
        $marketingPlan = $this->generateMarketingPlan();

        return [
            'plan_date' => Carbon::now()->toDateString(),
            'seasonal_plan' => $seasonalPlan,
            'inventory_plan' => $inventoryPlan,
            'purchase_plan' => $purchasePlan,
            'marketing_plan' => $marketingPlan,
            'key_recommendations' => $this->getKeyRecommendations($seasonalPlan, $inventoryPlan, $purchasePlan),
        ];
    }

    protected function generateSeasonalPlan(): array
    {
        $season = $this->getCurrentSeason();
        $nextSeason = $this->getNextSeason($season);

        $recommendations = [];

        switch ($season) {
            case 'spring':
                $recommendations[] = '增加轻薄面料商品（棉麻、雪纺）';
                $recommendations[] = '减少冬季厚款库存';
                $recommendations[] = '重点关注明亮色系（白色、浅粉、浅蓝）';
                break;
            case 'summer':
                $recommendations[] = '增加T恤、短裤、连衣裙类商品';
                $recommendations[] = '减少春季过渡款';
                $recommendations[] = '重点关注清凉色系（白色、浅绿、浅蓝）';
                break;
            case 'autumn':
                $recommendations[] = '增加卫衣、夹克、风衣类商品';
                $recommendations[] = '减少夏季清凉款库存';
                $recommendations[] = '重点关注大地色系（卡其、棕色、军绿）';
                break;
            case 'winter':
                $recommendations[] = '增加羽绒服、大衣、厚毛衣类商品';
                $recommendations[] = '减少秋季薄款';
                $recommendations[] = '重点关注深色系（黑色、深灰、酒红）';
                break;
        }

        return [
            'current_season' => $season,
            'next_season' => $nextSeason,
            'season_start' => $this->getSeasonStart($season),
            'recommendations' => $recommendations,
        ];
    }

    protected function generateInventoryPlan(): array
    {
        $recommendations = [];

        if ($this->memoryEngine) {
            try {
                $productSummary = $this->memoryEngine->product()->summarize();
                $highMarginCount = $productSummary['high_margin_count'] ?? 0;
                $hotSellers = $productSummary['hot_sellers_count'] ?? 0;

                if ($hotSellers > 0) {
                    $recommendations[] = "确保 {$hotSellers} 个热销商品库存充足";
                }

                if ($highMarginCount > 0) {
                    $recommendations[] = "优先采购 {$highMarginCount} 个高利润商品";
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        $recommendations[] = '保持安全库存水平，避免断货';
        $recommendations[] = '定期清理滞销库存，提高周转率';

        return [
            'recommendations' => $recommendations,
            'target_turnover_days' => 45,
            'target_inventory_days' => 60,
        ];
    }

    protected function generatePurchasePlan(): array
    {
        $recommendations = [];

        if ($this->memoryEngine) {
            try {
                $supplierSummary = $this->memoryEngine->supplier()->summarize();
                $stableSuppliers = $supplierSummary['stable_count'] ?? 0;
                $lowPriceSuppliers = $supplierSummary['low_price_count'] ?? 0;

                if ($stableSuppliers > 0) {
                    $recommendations[] = "优先从 {$stableSuppliers} 个稳定供应商采购";
                }

                if ($lowPriceSuppliers > 0) {
                    $recommendations[] = "关注 {$lowPriceSuppliers} 个低价供应商的价格优势";
                }
            } catch (\Exception $e) {
                // ignore
            }
        }

        $recommendations[] = '批量采购降低成本，但保持合理库存';
        $recommendations[] = '建立备选供应商，降低供应链风险';
        $recommendations[] = '提前30天规划季节性商品采购';

        return [
            'recommendations' => $recommendations,
            'purchase_frequency' => 'weekly',
            'lead_time_target' => 7,
        ];
    }

    protected function generateMarketingPlan(): array
    {
        $season = $this->getCurrentSeason();
        $recommendations = [];

        switch ($season) {
            case 'spring':
                $recommendations[] = '春季促销：买一送一/满减活动';
                $recommendations[] = '推广新款春装系列';
                break;
            case 'summer':
                $recommendations[] = '夏季清凉节促销';
                $recommendations[] = 'T恤/短裤组合优惠';
                break;
            case 'autumn':
                $recommendations[] = '秋季新品预售';
                $recommendations[] = '老客户专属折扣';
                break;
            case 'winter':
                $recommendations[] = '双11/圣诞促销活动';
                $recommendations[] = '冬装新品上市推广';
                break;
        }

        $recommendations[] = 'VIP客户优先推送新品';
        $recommendations[] = '关注节日前后的销售高峰';

        return [
            'season' => $season,
            'recommendations' => $recommendations,
        ];
    }

    protected function getKeyRecommendations($seasonal, $inventory, $purchase): array
    {
        $all = [];
        $all = array_merge($all, array_slice($seasonal['recommendations'] ?? [], 0, 3));
        $all = array_merge($all, array_slice($inventory['recommendations'] ?? [], 0, 2));
        $all = array_merge($all, array_slice($purchase['recommendations'] ?? [], 0, 2));

        return array_unique($all);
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

    protected function getNextSeason(string $current): string
    {
        $seasons = ['spring', 'summer', 'autumn', 'winter'];
        $index = array_search($current, $seasons);

        return $seasons[($index + 1) % 4];
    }

    protected function getSeasonStart(string $season): string
    {
        $year = Carbon::now()->year;

        return match ($season) {
            'spring' => "{$year}-03-01",
            'summer' => "{$year}-06-01",
            'autumn' => "{$year}-09-01",
            'winter' => "{$year}-12-01",
        };
    }

    public function toText(): string
    {
        $plan = $this->generateStrategicPlan();

        $text = "【AI 商业战略建议】\n\n";

        $text .= "当前季节：{$plan['seasonal_plan']['current_season']}\n";
        $text .= "下一季节：{$plan['seasonal_plan']['next_season']}\n\n";

        $text .= "📅 季节性建议：\n";
        foreach ($plan['seasonal_plan']['recommendations'] as $rec) {
            $text .= "  • {$rec}\n";
        }

        $text .= "\n📦 库存策略：\n";
        foreach ($plan['inventory_plan']['recommendations'] as $rec) {
            $text .= "  • {$rec}\n";
        }

        $text .= "\n🏭 采购策略：\n";
        foreach ($plan['purchase_plan']['recommendations'] as $rec) {
            $text .= "  • {$rec}\n";
        }

        $text .= "\n💡 核心建议：\n";
        foreach (array_slice($plan['key_recommendations'], 0, 5) as $rec) {
            $text .= "  • {$rec}\n";
        }

        return $text;
    }
}
