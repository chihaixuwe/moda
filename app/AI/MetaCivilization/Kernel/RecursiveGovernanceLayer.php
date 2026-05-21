<?php

namespace App\AI\MetaCivilization\Kernel;

use App\AI\MetaCivilization\Governance\MetaGovernor;
use App\AI\MetaCivilization\Governance\RecursiveGovernanceLayer as GovernanceRecursiveGovernanceLayer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveGovernanceLayer
{
    protected string $layerId;
    protected MetaGovernor $governor;
    protected GovernanceRecursiveGovernanceLayer $governance;
    protected array $history;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->layerId = uniqid('kernel_recursive_governance_', true);
        $this->config = array_merge([
            'approval_threshold' => 0.55,
            'risk_threshold' => 0.6,
            'max_recursive_depth' => 3,
        ], $config);

        $this->governor = MetaGovernor::make($this->config);
        $this->governance = GovernanceRecursiveGovernanceLayer::make($this->governor, ['approval_threshold' => $this->config['approval_threshold'], 'risk_threshold' => $this->config['risk_threshold']]);
        $this->history = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function reviewPlan(array $plan, array $context = []): array
    {
        Log::info('[RecursiveGovernanceLayer] Reviewing plan', [
            'layer_id' => $this->layerId,
            'plan' => $plan,
        ]);

        $objective = $plan['objective'] ?? ['purpose' => 'self governance'];
        if (!is_array($objective)) {
            $objective = ['purpose' => $objective];
        }

        $result = $this->governance->reviewPlan($objective, $context);
        $score = $result['quality_score'] ?? ($result['approved'] ? 0.75 : 0.45);

        $record = [
            'review_id' => uniqid('kernel_review_', true),
            'plan' => $plan,
            'score' => $score,
            'approved' => $result['approved'] ?? false,
            'risk' => $result['risk_level'] ?? 0.0,
            'recommendations' => $result['recommendations'] ?? [],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->history[] = $record;
        return $record;
    }

    public function authorizeRewrite(array $candidate): bool
    {
        $authorized = $this->governance->authorizeMutation($candidate);
        if (!$authorized) {
            Log::warning('[RecursiveGovernanceLayer] Rewrite authorization denied', ['candidate' => $candidate]);
        }

        return $authorized;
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
}
