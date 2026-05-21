<?php

namespace App\AI\Executive;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class CEODailyBriefing
{
    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected ?DecisionResult $decisionResult;
    protected CEOInsightEngine $insightEngine;
    protected CEOAlertEngine $alertEngine;
    protected CEOPlanningEngine $planningEngine;
    protected CEOApprovalCenter $approvalCenter;
    protected DailyCEOReport $dailyReport;

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
        $this->decisionResult = $decisionResult;

        $this->insightEngine = CEOInsightEngine::make($tenantId, $dataEngine, $memoryEngine, $decisionResult);
        $this->alertEngine = CEOAlertEngine::make($tenantId, $dataEngine, $memoryEngine, $decisionResult);
        $this->planningEngine = CEOPlanningEngine::make($tenantId, $dataEngine, $memoryEngine);
        $this->approvalCenter = CEOApprovalCenter::make($tenantId, $decisionResult);
        $this->dailyReport = DailyCEOReport::make($tenantId, $dataEngine, $memoryEngine, $decisionResult);
    }

    public static function make(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null
    ): self {
        return new self($tenantId, $dataEngine, $memoryEngine, $decisionResult);
    }

    public function generate(): array
    {
        $health = $this->insightEngine->getBusinessHealthScore();
        $alerts = $this->alertEngine->generateAlerts();
        $plan = $this->planningEngine->generateStrategicPlan();
        $approvals = $this->approvalCenter->getQuickApprovals();
        $report = $this->dailyReport->generate();

        $statusLabel = $this->getStatusLabel($health);

        return [
            'briefing_date' => Carbon::now()->toDateString(),
            'generated_at' => Carbon::now()->toDateTimeString(),
            'company_status' => [
                'label' => $statusLabel,
                'health_score' => $health['overall_score'],
                'health_label' => $health['overall_label'],
            ],
            'key_metrics' => [
                'today_revenue' => $report['key_metrics']['today_revenue'] ?? 0,
                'today_profit' => $report['key_metrics']['today_profit'] ?? 0,
                'inventory_risk_count' => $report['key_metrics']['inventory_risk_count'] ?? 0,
                'pending_decisions' => $approvals['total_pending'] ?? 0,
                'auto_executable' => $report['key_metrics']['auto_executable_count'] ?? 0,
            ],
            'health_scores' => $health['category_scores'],
            'top_alerts' => array_slice($alerts, 0, 5),
            'strategic_recommendations' => array_slice($plan['key_recommendations'], 0, 5),
            'approval_summary' => $approvals,
            'ceo_view' => $report['ceo_view'],
        ];
    }

    protected function getStatusLabel(array $health): string
    {
        $score = $health['overall_score'];

        if ($score >= 90) {
            return '优秀';
        }

        if ($score >= 75) {
            return '健康';
        }

        if ($score >= 60) {
            return '一般';
        }

        if ($score >= 40) {
            return '需关注';
        }

        return '紧急';
    }

    public function toText(): string
    {
        $briefing = $this->generate();

        $text = "【AI 企业总经理 - 每日简报】\n\n";
        $text .= "日期：{$briefing['briefing_date']}\n\n";

        $text .= "📊 今天公司状态：{$briefing['company_status']['label']}\n";
        $text .= "   企业健康度：{$briefing['company_status']['health_score']}分 ({$briefing['company_status']['health_label']})\n\n";

        $text .= "💰 营业额：\n";
        $text .= "   €" . number_format($briefing['key_metrics']['today_revenue'], 2) . "\n\n";

        $text .= "📈 利润：\n";
        $text .= "   €" . number_format($briefing['key_metrics']['today_profit'], 2) . "\n\n";

        $text .= "⚠ 风险：\n";
        $text .= "   {$briefing['key_metrics']['inventory_risk_count']} 个\n\n";

        $text .= "✅ AI 已自动执行：\n";
        $text .= "   {$briefing['key_metrics']['auto_executable']} 项\n\n";

        $text .= "⏳ 待老板确认：\n";
        $text .= "   {$briefing['key_metrics']['pending_decisions']} 项\n\n";

        if (!empty($briefing['strategic_recommendations'])) {
            $text .= "💡 建议：\n";
            foreach (array_slice($briefing['strategic_recommendations'], 0, 3) as $rec) {
                $text .= "   {$rec}\n";
            }
        }

        return $text;
    }
}
