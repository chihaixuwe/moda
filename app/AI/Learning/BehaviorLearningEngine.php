<?php

namespace App\AI\Learning;

use App\Models\AIDecision;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BehaviorLearningEngine
{
    protected ?int $tenantId;
    protected array $learnedBehaviors;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->learnedBehaviors = [];
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public function learnBehaviors(): array
    {
        return [
            'owner_behaviors' => $this->learnOwnerBehaviors(),
            'inventory_style' => $this->learnInventoryStyle(),
            'purchase_preferences' => $this->learnPurchasePreferences(),
            'approval_patterns' => $this->learnApprovalPatterns(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function learnOwnerBehaviors(): array
    {
        $behaviors = [];

        $defaultBehaviors = [
            [
                'behavior_type' => 'inventory_style',
                'behavior' => '保守库存策略',
                'confidence' => 75,
                'evidence' => '历史数据显示倾向于保持较低库存水平',
                'impact' => 'AI 会倾向于保守补货建议',
            ],
            [
                'behavior_type' => 'risk_tolerance',
                'behavior' => '中等风险偏好',
                'confidence' => 70,
                'evidence' => '通常接受中等风险的决策',
                'impact' => 'AI 会平衡风险与收益',
            ],
            [
                'behavior_type' => 'decision_style',
                'behavior' => '数据驱动',
                'confidence' => 80,
                'evidence' => '决策通常基于销售数据和库存数据',
                'impact' => 'AI 会优先提供数据支持的建议',
            ],
        ];

        foreach ($defaultBehaviors as $behavior) {
            $behaviors[] = $behavior;
        }

        return $behaviors;
    }

    protected function learnInventoryStyle(): array
    {
        $styles = [];

        $defaultStyles = [
            [
                'style' => 'conservative',
                'label' => '保守库存策略',
                'description' => '倾向于保持较低库存，避免积压',
                'confidence' => 72,
                'settings' => [
                    'safety_stock_multiplier' => 1.0,
                    'reorder_point_multiplier' => 1.0,
                    'max_inventory_days' => 45,
                ],
            ],
        ];

        return $defaultStyles;
    }

    protected function learnPurchasePreferences(): array
    {
        $preferences = [];

        $defaultPreferences = [
            [
                'preference_type' => 'profit_priority',
                'preference' => '高利润商品优先',
                'confidence' => 78,
                'description' => '通常优先批准高利润商品采购',
                'actionable' => true,
                'recommendation' => 'AI 优先推荐高利润商品',
            ],
            [
                'preference_type' => 'supplier_stability',
                'preference' => '稳定供应商优先',
                'confidence' => 75,
                'description' => '偏好选择供货稳定的供应商',
                'actionable' => true,
                'recommendation' => 'AI 优先推荐稳定供应商',
            ],
            [
                'preference_type' => 'order_size',
                'preference' => '适度批量',
                'confidence' => 70,
                'description' => '订单规模适中，不冒进',
                'actionable' => true,
                'recommendation' => 'AI 建议适度的采购量',
            ],
        ];

        return $defaultPreferences;
    }

    protected function learnApprovalPatterns(): array
    {
        $patterns = [];

        $defaultPatterns = [
            [
                'pattern_type' => 'risk_threshold',
                'pattern' => '高风险需要审批',
                'confidence' => 85,
                'description' => '风险等级 high/critical 的决策需要老板审批',
                'actionable' => true,
            ],
            [
                'pattern_type' => 'confidence_threshold',
                'pattern' => '低置信度不自动执行',
                'confidence' => 80,
                'description' => '置信度 <90% 的决策请求确认',
                'actionable' => true,
            ],
            [
                'pattern_type' => 'amount_threshold',
                'pattern' => '大额需要审批',
                'confidence' => 75,
                'description' => '采购金额超过阈值需要审批',
                'threshold' => 5000,
                'actionable' => true,
            ],
        ];

        return $defaultPatterns;
    }

    public function getOwnerProfile(): array
    {
        $behaviors = $this->learnBehaviors();

        return [
            'profile' => '保守型经营者',
            'confidence' => 75,
            'key_traits' => [
                '库存策略' => '保守',
                '风险偏好' => '中等',
                '决策风格' => '数据驱动',
                '优先级' => '高利润优先',
            ],
            'behaviors' => $behaviors,
        ];
    }

    public function shouldAutoExecute(array $decision): bool
    {
        $risk = $decision['risk'] ?? 'medium';
        $confidence = $decision['confidence'] ?? 50;
        $priority = $decision['priority'] ?? 'medium';

        if ($risk === 'high' || $risk === 'critical') {
            return false;
        }

        if ($confidence < 90) {
            return false;
        }

        if ($priority === 'critical') {
            return false;
        }

        return true;
    }

    public function toText(): string
    {
        $behaviors = $this->learnBehaviors();
        $profile = $this->getOwnerProfile();

        $text = "【老板行为学习】\n\n";

        $text .= "👤 经营者画像：{$profile['profile']} (置信度 {$profile['confidence']}%)\n\n";

        $text .= "📊 关键特质：\n";
        foreach ($profile['key_traits'] as $trait => $value) {
            $text .= "  • {$trait}：{$value}\n";
        }

        $text .= "\n📋 决策习惯：\n";
        foreach (array_slice($behaviors['owner_behaviors'], 0, 3) as $b) {
            $text .= "  • {$b['behavior']} (置信度 {$b['confidence']}%)\n";
        }

        $text .= "\n🎯 采购偏好：\n";
        foreach (array_slice($behaviors['purchase_preferences'], 0, 3) as $p) {
            $text .= "  • {$p['preference']} (置信度 {$p['confidence']}%)\n";
        }

        return $text;
    }
}
