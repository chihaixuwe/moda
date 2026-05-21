<?php

namespace App\AI\Learning;

use App\Models\AIAction;
use App\Models\AIDecision;
use Carbon\Carbon;

class LearningFeedbackEngine
{
    protected ?int $tenantId;
    protected array $feedbackLog;

    public const FEEDBACK_POSITIVE = 'positive';
    public const FEEDBACK_NEGATIVE = 'negative';
    public const FEEDBACK_NEUTRAL = 'neutral';

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->feedbackLog = [];
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    public function recordFeedback(
        int $decisionId,
        string $feedbackType,
        ?string $comments = null,
        ?array $outcomeData = null
    ): array {
        $decision = AIDecision::find($decisionId);

        if (!$decision) {
            throw new \Exception('Decision not found');
        }

        $feedback = [
            'decision_id' => $decisionId,
            'feedback_type' => $feedbackType,
            'comments' => $comments,
            'outcome_data' => $outcomeData,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->feedbackLog[] = $feedback;

        $this->applyLearning($decision, $feedbackType, $outcomeData);

        return $feedback;
    }

    protected function applyLearning(AIDecision $decision, string $feedbackType, ?array $outcomeData): void
    {
        switch ($feedbackType) {
            case self::FEEDBACK_POSITIVE:
                $this->learnFromSuccess($decision, $outcomeData);
                break;
            case self::FEEDBACK_NEGATIVE:
                $this->learnFromFailure($decision, $outcomeData);
                break;
            case self::FEEDBACK_NEUTRAL:
            default:
                $this->learnFromNeutral($decision, $outcomeData);
                break;
        }
    }

    protected function learnFromSuccess(AIDecision $decision, ?array $outcomeData): void
    {
        $currentConfidence = $decision->confidence ?? 50;

        $newConfidence = min(100, $currentConfidence + 5);

        $this->logLearning(
            'success_reinforcement',
            "决策成功，未来同类决策置信度 +5%",
            [
                'decision_type' => $decision->decision_type,
                'department' => $decision->department,
                'old_confidence' => $currentConfidence,
                'new_confidence' => $newConfidence,
            ]
        );
    }

    protected function learnFromFailure(AIDecision $decision, ?array $outcomeData): void
    {
        $currentConfidence = $decision->confidence ?? 50;

        $newConfidence = max(0, $currentConfidence - 10);

        $reason = $outcomeData['reason'] ?? '决策未达预期';

        $this->logLearning(
            'failure_adjustment',
            "决策失败，未来同类决策置信度 -10%：{$reason}",
            [
                'decision_type' => $decision->decision_type,
                'department' => $decision->department,
                'old_confidence' => $currentConfidence,
                'new_confidence' => $newConfidence,
                'failure_reason' => $reason,
            ]
        );
    }

    protected function learnFromNeutral(AIDecision $decision, ?array $outcomeData): void
    {
        $this->logLearning(
            'neutral_observation',
            '决策中性，记录观察数据',
            [
                'decision_type' => $decision->decision_type,
                'department' => $decision->department,
            ]
        );
    }

    public function recordActionOutcome(
        int $actionId,
        string $outcome,
        ?string $comments = null,
        ?array $metrics = null
    ): array {
        $action = AIAction::find($actionId);

        if (!$action) {
            throw new \Exception('Action not found');
        }

        $outcomeRecord = [
            'action_id' => $actionId,
            'outcome' => $outcome,
            'comments' => $comments,
            'metrics' => $metrics,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        if ($outcome === 'failed') {
            $this->logLearning(
                'action_failure',
                "动作执行失败：{$comments}",
                [
                    'action_type' => $action->action_type,
                    'reason' => $comments,
                ]
            );
        } elseif ($outcome === 'success') {
            $this->logLearning(
                'action_success',
                '动作执行成功',
                [
                    'action_type' => $action->action_type,
                ]
            );
        }

        return $outcomeRecord;
    }

    public function recordSupplierFeedback(
        int $supplierId,
        string $feedbackType,
        ?string $reason = null
    ): void {
        $this->logLearning(
            'supplier_feedback',
            "供应商反馈：{$feedbackType}",
            [
                'supplier_id' => $supplierId,
                'feedback_type' => $feedbackType,
                'reason' => $reason,
            ]
        );
    }

    public function recordProductPerformance(
        int $productId,
        string $performance,
        ?array $metrics = null
    ): void {
        $this->logLearning(
            'product_performance',
            "商品表现：{$performance}",
            [
                'product_id' => $productId,
                'performance' => $performance,
                'metrics' => $metrics,
            ]
        );
    }

    protected function logLearning(string $learningType, string $description, array $data): void
    {
        $this->feedbackLog[] = [
            'learning_type' => $learningType,
            'description' => $description,
            'data' => $data,
            'learned_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getLearningLog(): array
    {
        return $this->feedbackLog;
    }

    public function getLearningSummary(): array
    {
        $successCount = 0;
        $failureCount = 0;
        $neutralCount = 0;

        foreach ($this->feedbackLog as $log) {
            if (str_contains($log['learning_type'] ?? '', 'success')) {
                $successCount++;
            } elseif (str_contains($log['learning_type'] ?? '', 'failure')) {
                $failureCount++;
            } else {
                $neutralCount++;
            }
        }

        return [
            'total_learning_events' => count($this->feedbackLog),
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'neutral_count' => $neutralCount,
            'learning_rate' => $successCount + $failureCount > 0
                ? round($successCount / ($successCount + $failureCount) * 100, 1)
                : 0,
            'recent_learnings' => array_slice($this->feedbackLog, -10),
        ];
    }

    public function toText(): string
    {
        $summary = $this->getLearningSummary();

        $text = "【AI 自我纠错系统】\n\n";

        $text .= "📊 学习统计：\n";
        $text .= "  总学习事件：{$summary['total_learning_events']}\n";
        $text .= "  成功学习：{$summary['success_count']}\n";
        $text .= "  失败调整：{$summary['failure_count']}\n";
        $text .= "  学习率：{$summary['learning_rate']}%\n\n";

        if (!empty($summary['recent_learnings'])) {
            $text .= "🔄 最近学习：\n";
            foreach (array_slice($summary['recent_learnings'], -5) as $learning) {
                $text .= "  • {$learning['description']}\n";
            }
        }

        return $text;
    }
}
