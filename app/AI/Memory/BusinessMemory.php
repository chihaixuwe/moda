<?php

namespace App\AI\Memory;

use App\Models\AIMemory;
use Carbon\Carbon;

class BusinessMemory
{
    protected ?int $tenantId;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
    }

    public function addMemory(string $category, string $key, array $value, ?string $summary = null): AIMemory
    {
        return AIMemory::create([
            'tenant_id' => $this->tenantId,
            'department' => 'business',
            'category' => $category,
            'memory_key' => $key,
            'value' => $value,
            'summary' => $summary,
            'source' => 'business_memory',
        ]);
    }

    public function getMemory(string $category, ?string $key = null, int $limit = 50): array
    {
        $query = AIMemory::where('department', 'business')
            ->where('category', $category);

        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }

        if ($key) {
            $query->where('memory_key', $key);
        }

        return $query->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function rememberOwnerHabit(string $habitType, array $habitData, ?string $summary = null): AIMemory
    {
        $today = Carbon::now()->toDateString();
        return $this->addMemory(
            'owner_habit',
            "{$habitType}_{$today}",
            $habitData,
            $summary ?? "记录老板 {$habitType} 操作习惯"
        );
    }

    public function rememberBusinessStyle(string $styleType, array $styleData): AIMemory
    {
        return $this->addMemory(
            'business_style',
            $styleType,
            $styleData,
            "企业经营风格记录: {$styleType}"
        );
    }

    public function rememberHighProfitPeriod(array $periodData): AIMemory
    {
        return $this->addMemory(
            'high_profit',
            'period_' . Carbon::now()->toDateString(),
            $periodData,
            '高利润周期记录'
        );
    }

    public function rememberHighRiskPeriod(array $riskData): AIMemory
    {
        return $this->addMemory(
            'high_risk',
            'period_' . Carbon::now()->toDateString(),
            $riskData,
            '高风险周期记录'
        );
    }

    public function rememberGrowthTrend(array $growthData): AIMemory
    {
        return $this->addMemory(
            'growth',
            'trend_' . Carbon::now()->toDateString(),
            $growthData,
            '企业成长趋势记录'
        );
    }

    public function rememberDecision(string $decisionType, array $decisionData, string $outcome): AIMemory
    {
        return $this->addMemory(
            'decision',
            $decisionType . '_' . Carbon::now()->timestamp,
            array_merge($decisionData, ['outcome' => $outcome]),
            "决策记录: {$decisionType} - 结果: {$outcome}"
        );
    }

    public function rememberApprovalPattern(string $actionType, bool $approved, array $context = []): AIMemory
    {
        return $this->addMemory(
            'approval_pattern',
            $actionType . '_' . Carbon::now()->timestamp,
            array_merge($context, ['action_type' => $actionType, 'approved' => $approved]),
            "审批模式记录: {$actionType} - " . ($approved ? '通过' : '拒绝')
        );
    }

    public function getOwnerHabits(string $habitType, int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'business')
            ->where('category', 'owner_habit')
            ->where('memory_key', 'like', "{$habitType}_%")
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getBusinessStyle(): array
    {
        return AIMemory::where('department', 'business')
            ->where('category', 'business_style')
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->toArray();
    }

    public function getHighProfitPeriods(int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'business')
            ->where('category', 'high_profit')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getHighRiskPeriods(int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'business')
            ->where('category', 'high_risk')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getGrowthTrends(int $days = 365): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'business')
            ->where('category', 'growth')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }

    public function getDecisionHistory(string $decisionType = null, int $limit = 30): array
    {
        $query = AIMemory::where('department', 'business')
            ->where('category', 'decision');

        if ($decisionType) {
            $query->where('memory_key', 'like', "{$decisionType}_%");
        }

        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }

        return $query->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function getApprovalPatterns(string $actionType = null, int $limit = 50): array
    {
        $query = AIMemory::where('department', 'business')
            ->where('category', 'approval_pattern');

        if ($actionType) {
            $query->where('memory_key', 'like', "{$actionType}_%");
        }

        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }

        return $query->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function predictOwnerDecision(string $actionType, array $context = []): array
    {
        $patterns = $this->getApprovalPatterns($actionType, 20);
        if (empty($patterns)) {
            return ['confidence' => 0, 'prediction' => 'unknown'];
        }

        $approvedCount = 0;
        foreach ($patterns as $pattern) {
            if ($pattern['value']['approved'] ?? false) {
                $approvedCount++;
            }
        }

        $approvalRate = $approvedCount / count($patterns);

        return [
            'confidence' => min(0.9, count($patterns) / 20),
            'approval_rate' => $approvalRate,
            'prediction' => $approvalRate >= 0.7 ? 'approve' : ($approvalRate <= 0.3 ? 'reject' : 'uncertain'),
            'sample_size' => count($patterns),
        ];
    }

    public function getBusinessStyleSummary(): array
    {
        $styles = $this->getBusinessStyle();
        $habits = array_merge(
            $this->getOwnerHabits('inventory', 30),
            $this->getOwnerHabits('purchase', 30),
            $this->getOwnerHabits('pricing', 30)
        );

        $isConservative = !empty($this->getHighRiskPeriods(60));
        $isAggressive = !empty($this->getHighProfitPeriods(60));

        return [
            'style_tags' => array_filter([
                $isConservative ? 'conservative' : null,
                $isAggressive ? 'aggressive' : null,
            ]),
            'total_style_records' => count($styles),
            'total_habit_records' => count($habits),
            'risk_tolerance' => $isConservative ? 'low' : 'medium',
        ];
    }

    public function summarize(): array
    {
        return [
            'business_style_summary' => $this->getBusinessStyleSummary(),
            'high_profit_periods_count' => count($this->getHighProfitPeriods()),
            'high_risk_periods_count' => count($this->getHighRiskPeriods()),
            'growth_trends_count' => count($this->getGrowthTrends()),
            'decision_history_count' => count($this->getDecisionHistory()),
            'recent_updates' => AIMemory::where('department', 'business')
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['summary', 'created_at'])
                ->toArray(),
        ];
    }

    public function score(): float
    {
        $styleCount = count($this->getBusinessStyle());
        $habitCount = count(array_merge(
            $this->getOwnerHabits('inventory', 30),
            $this->getOwnerHabits('purchase', 30)
        ));
        $decisionCount = count($this->getDecisionHistory(null, 20));

        $total = $styleCount + $habitCount + $decisionCount + 1;
        $score = min(100, ($total / 50) * 100);

        return round($score, 2);
    }

    public function forget(string $category, ?string $key = null): int
    {
        $query = AIMemory::where('department', 'business')->where('category', $category);
        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }
        if ($key) {
            $query->where('memory_key', $key);
        }
        return $query->delete();
    }
}
