<?php

namespace App\AI\Replay;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class DecisionComparator
{
    protected array $comparison;
    protected array $details;
    protected array $metadata;

    public function __construct()
    {
        $this->comparison = [];
        $this->details = [];
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function getComparison(): array
    {
        return $this->comparison;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function compare(Collection $aiResults, Collection $humanResults): array
    {
        $this->comparison = [];
        $this->details = [];

        Log::info("[DecisionComparator] Starting comparison", [
            'ai_count' => $aiResults->count(),
            'human_count' => $humanResults->count(),
        ]);

        $aiScore = $this->calculateTotalScore($aiResults, 'ai');
        $humanScore = $this->calculateTotalScore($humanResults, 'human');

        $aiAdvantage = $aiScore - $humanScore;
        $winner = $aiScore > $humanScore ? 'AI' : ($humanScore > $aiScore ? 'HUMAN' : 'TIE');

        $this->comparison = [
            'ai_score' => $aiScore,
            'human_score' => $humanScore,
            'ai_advantage' => $aiAdvantage,
            'winner' => $winner,
            'ai_win_count' => $this->countWins($aiResults, $humanResults, 'ai'),
            'human_win_count' => $this->countWins($aiResults, $humanResults, 'human'),
            'tie_count' => $this->countWins($aiResults, $humanResults, 'tie'),
        ];

        $this->details = $this->generateDetails($aiResults, $humanResults);

        $this->metadata['compared_at'] = Carbon::now()->toDateTimeString();

        Log::info("[DecisionComparator] Comparison complete", $this->comparison);

        return $this->comparison;
    }

    protected function calculateTotalScore(Collection $results, string $type): float
    {
        $totalScore = 0.0;

        foreach ($results as $result) {
            $totalScore += $this->scoreDecision($result, $type);
        }

        return round($totalScore, 2);
    }

    protected function scoreDecision(array $decision, string $type): float
    {
        if (!$decision) {
            return 0;
        }

        $profit = $this->extractProfit($decision);
        $cost = $this->extractCost($decision);
        $risk = $this->extractRisk($decision);
        $speed = $this->extractSpeed($decision);

        $score = $profit - $cost - $risk + $speed;

        return max(0, round($score, 2));
    }

    protected function extractProfit(array $decision): float
    {
        if (isset($decision['runner_result'])) {
            return $decision['runner_result']['success_step_count'] ?? 0 * 10;
        }

        if (isset($decision['total_cost'])) {
            return max(0, 1000 - ($decision['total_cost'] ?? 0));
        }

        return 50;
    }

    protected function extractCost(array $decision): float
    {
        if (isset($decision['total_cost'])) {
            return $decision['total_cost'] / 100;
        }

        if (isset($decision['unit_cost'])) {
            return ($decision['unit_cost'] ?? 0) * ($decision['quantity'] ?? 0) / 100;
        }

        return 10;
    }

    protected function extractRisk(array $decision): float
    {
        $riskLevel = $decision['risk_level'] ?? 'medium';

        switch ($riskLevel) {
            case 'critical':
                return 50;
            case 'high':
                return 30;
            case 'medium':
                return 15;
            case 'low':
                return 5;
            default:
                return 10;
        }
    }

    protected function extractSpeed(array $decision): float
    {
        if (isset($decision['runner_result'])) {
            return 20;
        }

        return 10;
    }

    protected function countWins(Collection $aiResults, Collection $humanResults, string $winner): int
    {
        $count = 0;
        $maxIndex = min($aiResults->count(), $humanResults->count());

        for ($i = 0; $i < $maxIndex; $i++) {
            $aiResult = $aiResults->get($i);
            $humanResult = $humanResults->get($i);

            if (!$aiResult || !$humanResult) {
                continue;
            }

            $aiScore = $this->scoreDecision($aiResult, 'ai');
            $humanScore = $this->scoreDecision($humanResult, 'human');

            if ($winner === 'ai' && $aiScore > $humanScore) {
                $count++;
            } elseif ($winner === 'human' && $humanScore > $aiScore) {
                $count++;
            } elseif ($winner === 'tie' && $aiScore === $humanScore) {
                $count++;
            }
        }

        return $count;
    }

    protected function generateDetails(Collection $aiResults, Collection $humanResults): array
    {
        $details = [];
        $maxIndex = min($aiResults->count(), $humanResults->count());

        for ($i = 0; $i < $maxIndex; $i++) {
            $aiResult = $aiResults->get($i);
            $humanResult = $humanResults->get($i);

            if (!$aiResult || !$humanResult) {
                continue;
            }

            $aiScore = $this->scoreDecision($aiResult, 'ai');
            $humanScore = $this->scoreDecision($humanResult, 'human');
            $eventWinner = $aiScore > $humanScore ? 'AI' : ($humanScore > $aiScore ? 'HUMAN' : 'TIE');

            $details[] = [
                'index' => $i,
                'event_type' => $aiResult['event_type'] ?? 'unknown',
                'ai_score' => $aiScore,
                'human_score' => $humanScore,
                'winner' => $eventWinner,
                'ai_advantage' => $aiScore - $humanScore,
            ];
        }

        return $details;
    }

    public function toArray(): array
    {
        return [
            'comparison' => $this->comparison,
            'details' => $this->details,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Decision Comparator】\n";

        if (!empty($this->comparison)) {
            $text .= "\n📊 对比结果:\n";
            $text .= "  AI 得分: {$this->comparison['ai_score']}\n";
            $text .= "  人类得分: {$this->comparison['human_score']}\n";
            $text .= "  AI 优势: {$this->comparison['ai_advantage']}\n";
            $text .= "  胜者: {$this->comparison['winner']}\n";
            $text .= "\n🏆 胜利统计:\n";
            $text .= "  AI 胜利: {$this->comparison['ai_win_count']}\n";
            $text .= "  人类胜利: {$this->comparison['human_win_count']}\n";
            $text .= "  平局: {$this->comparison['tie_count']}\n";
        }

        if (!empty($this->details)) {
            $text .= "\n---\n";
            $text .= "📋 详细对比:\n";

            foreach ($this->details as $detail) {
                $index = $detail['index'] + 1;
                $eventType = $detail['event_type'] ?? 'unknown';
                $winner = $detail['winner'] ?? 'TIE';
                $winnerIcon = $winner === 'AI' ? '🤖' : ($winner === 'HUMAN' ? '👤' : '🤝');

                $text .= "\n  [{$index}] {$eventType}\n";
                $text .= "      AI: {$detail['ai_score']} | 人类: {$detail['human_score']}\n";
                $text .= "      胜者: {$winnerIcon} {$winner}\n";
            }
        }

        return $text;
    }
}
