<?php

namespace App\AI\Replay;

use Carbon\Carbon;

class ReplayReportGenerator
{
    protected array $result;

    public function __construct(array $result = [])
    {
        $this->result = $result;
    }

    public static function make(array $result = []): self
    {
        return new self($result);
    }

    public function setResult(array $result): self
    {
        $this->result = $result;
        return $this;
    }

    public function getResult(): array
    {
        return $this->result;
    }

    public function generate(array $result = null): string
    {
        if ($result !== null) {
            $this->result = $result;
        }

        $comparison = $this->result['comparison'] ?? [];
        $kpi = $this->result['kpi'] ?? [];

        $text = "
================================================================================
                      AI 企业回放报告
================================================================================

📋 报告信息
----------
回放 ID: " . (isset($this->result['replay_id']) ? $this->result['replay_id'] : 'N/A') . "
生成时间: " . Carbon::now()->toDateTimeString() . "
开始时间: " . (isset($this->result['started_at']) ? $this->result['started_at'] : 'N/A') . "
结束时间: " . (isset($this->result['ended_at']) ? $this->result['ended_at'] : 'N/A') . "
耗时: " . (isset($this->result['duration_seconds']) ? $this->result['duration_seconds'] : 0) . " 秒
Dry Run: " . ((isset($this->result['dry_run']) && $this->result['dry_run']) ? '是' : '否') . "

================================================================================
                        🧠 AI vs 人类 对比结果
================================================================================

📊 胜负统计
----------
AI 得分: " . (isset($comparison['ai_score']) ? $comparison['ai_score'] : 0) . "
人类得分: " . (isset($comparison['human_score']) ? $comparison['human_score'] : 0) . "
AI 优势: " . (isset($comparison['ai_advantage']) ? $comparison['ai_advantage'] : 0) . "
胜者: " . $this->getWinnerEmoji((isset($comparison['winner']) ? $comparison['winner'] : 'TIE')) . " " . (isset($comparison['winner']) ? $comparison['winner'] : 'TIE') . "

🏆 胜利统计
----------
AI 胜利: " . (isset($comparison['ai_win_count']) ? $comparison['ai_win_count'] : 0) . " 次
人类胜利: " . (isset($comparison['human_win_count']) ? $comparison['human_win_count'] : 0) . " 次
平局: " . (isset($comparison['tie_count']) ? $comparison['tie_count'] : 0) . " 次

================================================================================
                        📈 AI 企业 KPI
================================================================================

🏭 AI 企业评分: " . (isset($kpi['ai_enterprise_score']) ? $kpi['ai_enterprise_score'] : 0) . " / 100
评级: " . $this->getRating((isset($kpi['ai_enterprise_score']) ? $kpi['ai_enterprise_score'] : 0)) . "

💰 利润提升: +" . (isset($kpi['profit_diff']) ? $kpi['profit_diff'] : 0) . "
📦 库存效率: " . (isset($kpi['inventory_efficiency']) ? $kpi['inventory_efficiency'] : 0) . "x
⚡ 决策速度: +" . (isset($kpi['decision_speed']) ? $kpi['decision_speed'] : 0) . "x
🛡️  风险降低: -" . (isset($kpi['risk_reduction']) ? $kpi['risk_reduction'] : 0) . "
🔄 缺货率降低: " . (isset($kpi['stockout_reduction']) ? $kpi['stockout_reduction'] : 0) . "%
💵 成本节约: +" . (isset($kpi['cost_savings']) ? $kpi['cost_savings'] : 0) . "

================================================================================
                        📋 数据统计
================================================================================

总记录数: " . (isset($this->result['data_loader']['total_records']) ? $this->result['data_loader']['total_records'] : 0) . "
  订单: " . (isset($this->result['data_loader']['orders_count']) ? $this->result['data_loader']['orders_count'] : 0) . "
  库存变化: " . (isset($this->result['data_loader']['inventory_changes_count']) ? $this->result['data_loader']['inventory_changes_count'] : 0) . "
  采购记录: " . (isset($this->result['data_loader']['purchase_records_count']) ? $this->result['data_loader']['purchase_records_count'] : 0) . "
  现金流变化: " . (isset($this->result['data_loader']['cashflow_changes_count']) ? $this->result['data_loader']['cashflow_changes_count'] : 0) . "

AI 事件数: " . (isset($this->result['event_rebuilder']['total_events']) ? $this->result['event_rebuilder']['total_events'] : 0) . "
  StockLow: " . (isset($this->result['event_rebuilder']['events_by_type']['stock_low']) ? $this->result['event_rebuilder']['events_by_type']['stock_low'] : 0) . "
  SalesSpike: " . (isset($this->result['event_rebuilder']['events_by_type']['sales_spike']) ? $this->result['event_rebuilder']['events_by_type']['sales_spike'] : 0) . "
  CashflowRisk: " . (isset($this->result['event_rebuilder']['events_by_type']['cashflow_risk']) ? $this->result['event_rebuilder']['events_by_type']['cashflow_risk'] : 0) . "
  HotProduct: " . (isset($this->result['event_rebuilder']['events_by_type']['hot_product_detected']) ? $this->result['event_rebuilder']['events_by_type']['hot_product_detected'] : 0) . "

AI 结果数: " . (isset($this->result['ai_results_count']) ? $this->result['ai_results_count'] : 0) . "
人类结果数: " . (isset($this->result['human_results_count']) ? $this->result['human_results_count'] : 0) . "

================================================================================
                        🎯 结论与建议
================================================================================

" . $this->generateConclusion($comparison, $kpi) . "

================================================================================
                        🏭 AI 自主经营企业系统
================================================================================

本报告由 AI Enterprise Operating System 自动生成

© 2026 AI Autonomous Enterprise
================================================================================
";

        return $text;
    }

    protected function getWinnerEmoji(string $winner): string
    {
        switch ($winner) {
            case 'AI':
                return '🤖';
            case 'HUMAN':
                return '👤';
            default:
                return '🤝';
        }
    }

    protected function getRating(float $score): string
    {
        if ($score >= 90) {
            return '🌟 优秀 (Excellent)';
        } elseif ($score >= 75) {
            return '✨ 良好 (Good)';
        } elseif ($score >= 60) {
            return '✅ 及格 (Pass)';
        } else {
            return '⚠️  需要改进 (Needs Improvement)';
        }
    }

    protected function generateConclusion(array $comparison, array $kpi): string
    {
        $winner = $comparison['winner'] ?? 'TIE';
        $aiAdvantage = $comparison['ai_advantage'] ?? 0;
        $aiEnterpriseScore = $kpi['ai_enterprise_score'] ?? 0;

        $conclusion = "";

        if ($winner === 'AI') {
            $conclusion .= "🎉 恭喜！AI 在本次回放中表现优于人类！\n\n";
            $conclusion .= "AI 优势分析:\n";
            if ($aiAdvantage > 100) {
                $conclusion .= "  • AI 表现显著优于人类，优势明显\n";
            } elseif ($aiAdvantage > 50) {
                $conclusion .= "  • AI 表现较好，有一定优势\n";
            } else {
                $conclusion .= "  • AI 略优于人类，可继续优化\n";
            }
        } elseif ($winner === 'HUMAN') {
            $conclusion .= "📊 人类在本次回放中表现较好。\n\n";
            $conclusion .= "建议优化方向:\n";
            $conclusion .= "  • 分析 AI 决策逻辑\n";
            $conclusion .= "  • 调整 AI 权重参数\n";
            $conclusion .= "  • 增加更多训练数据\n";
        } else {
            $conclusion .= "🤝 AI 与人类表现相当。\n\n";
            $conclusion .= "建议优化方向:\n";
            $conclusion .= "  • 继续优化 AI 决策\n";
            $conclusion .= "  • 扩大回放数据范围\n";
        }

        $conclusion .= "\n";

        if ($aiEnterpriseScore >= 90) {
            $conclusion .= "🏆 AI 企业系统表现优秀，可以考虑进入 Phase 4！\n";
        } elseif ($aiEnterpriseScore >= 75) {
            $conclusion .= "✨ AI 企业系统表现良好，继续优化后可进入 Phase 4。\n";
        } elseif ($aiEnterpriseScore >= 60) {
            $conclusion .= "✅ AI 企业系统基本合格，建议在 Phase 3 继续优化。\n";
        } else {
            $conclusion .= "⚠️  AI 企业系统需要改进，建议在 Phase 3 继续完善。\n";
        }

        return $conclusion;
    }

    public function generateShortSummary(array $result = null): string
    {
        if ($result !== null) {
            $this->result = $result;
        }

        $comparison = $this->result['comparison'] ?? [];
        $kpi = $this->result['kpi'] ?? [];

        return "
📊 AI 企业回放摘要
------------------
胜者: " . $this->getWinnerEmoji((isset($comparison['winner']) ? $comparison['winner'] : 'TIE')) . " " . (isset($comparison['winner']) ? $comparison['winner'] : 'TIE') . "
AI 得分: " . (isset($comparison['ai_score']) ? $comparison['ai_score'] : 0) . "
人类得分: " . (isset($comparison['human_score']) ? $comparison['human_score'] : 0) . "
AI 企业评分: " . (isset($kpi['ai_enterprise_score']) ? $kpi['ai_enterprise_score'] : 0) . " / 100
利润提升: +" . (isset($kpi['profit_diff']) ? $kpi['profit_diff'] : 0) . "
库存效率: " . (isset($kpi['inventory_efficiency']) ? $kpi['inventory_efficiency'] : 0) . "x
决策速度: +" . (isset($kpi['decision_speed']) ? $kpi['decision_speed'] : 0) . "x
";
    }

    public function toArray(): array
    {
        return [
            'result' => $this->result,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}
