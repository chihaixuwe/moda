<?php

namespace App\AI\MetaCivilization\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveGovernanceLayer
{
    protected string $layerId;
    protected MetaGovernor $governor;
    protected array $history;
    protected array $config;

    public function __construct(MetaGovernor $governor, array $config = [])
    {
        $this->layerId = uniqid('recursive_governance_', true);
        $this->governor = $governor;
        $this->config = array_merge([
            'approval_threshold' => 0.55,
            'recursive_depth_limit' => 3,
            'risk_threshold' => 0.6,
        ], $config);
        $this->history = [];
    }

    public static function make(MetaGovernor $governor, array $config = []): self
    {
        return new self($governor, $config);
    }

    public function reviewPlan(array $plan, array $context = []): array
    {
        Log::info('[RecursiveGovernanceLayer] Reviewing governance plan', [
            'layer_id' => $this->layerId,
            'objective' => $plan['objective'] ?? null,
        ]);

        $objective = $plan['objective'] ?? ['purpose' => 'stabilize meta civilization'];
        $analysis = $this->governor->reviewRealityPlan($objective, array_merge($context, ['plan_hint' => $plan]));
        $qualityScore = $analysis['quality_score'] ?? 0.5;
        $approved = $qualityScore >= $this->config['approval_threshold'];
        $riskLevel = $this->estimateRisk($plan, $context);

        $record = [
            'review_id' => uniqid('review_', true),
            'objective' => $objective,
            'quality_score' => $qualityScore,
            'approved' => $approved,
            'risk_level' => $riskLevel,
            'recommendations' => $analysis['recommendations'] ?? [],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if ($riskLevel > $this->config['risk_threshold']) {
            $record['approved'] = false;
            $record['rejection_reason'] = 'Risk exceeds governance threshold';
        }

        $this->history[] = $record;
        return $record;
    }

    public function authorizeRecursiveRewrite(array $candidate): bool
    {
        if (!$this->governor->authorizeMutation($candidate)) {
            return false;
        }

        $allowed = $candidate['risk'] ?? 0 <= $this->config['risk_threshold'];
        return $allowed;
    }

    public function estimateRisk(array $plan, array $context = []): float
    {
        $base = $plan['complexity'] ?? 0.35;
        $adaptive = ($context['external_risk'] ?? 0.15) + ($context['system_risk'] ?? 0.1);
        $score = min(1.0, max(0.0, $base + $adaptive + mt_rand(0, 10) / 100));

        return $score;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function toArray(): array
    {
        return [
            'layer_id' => $this->layerId,
            'review_count' => count($this->history),
            'last_review' => end($this->history) ?: null,
        ];
    }

    public function toText(): string
    {
        $text = "【Recursive Governance Layer】\n";
        $text .= "Layer ID: {$this->layerId}\n";
        $text .= "Reviews: " . count($this->history) . "\n";
        $text .= "Approval Threshold: " . $this->config['approval_threshold'] . "\n";
        $text .= "Risk Threshold: " . $this->config['risk_threshold'] . "\n";
        $text .= "Purpose: 递归治理层 - 在现实执行之前检查计划、评估风险、批准重写。\n";

        return $text;
    }
}
