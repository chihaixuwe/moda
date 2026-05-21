<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CodeMutationEngine
{
    protected string $engineId;
    protected array $config;
    protected array $mutationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('mutation_', true);
        $this->config = array_merge([
            'mutation_rate' => 0.1,
            'risk_threshold' => 0.5,
            'enable_mutation' => true,
        ], $config);
        $this->mutationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function mutate(array $metrics): array
    {
        Log::info("[CodeMutationEngine] Starting mutation", [
            'engine_id' => $this->engineId,
        ]);

        $mutation = [
            'mutation_id' => uniqid('mut_', true),
            'metrics' => $metrics,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $changes = [];

        $profitDrop = $metrics['profit_drop'] ?? 0;
        if ($profitDrop > 0.1) {
            $changes[] = [
                'type' => 'demand_sensitivity',
                'action' => 'increase',
                'reason' => 'Profit drop detected',
                'confidence' => 0.85,
            ];
        }

        $riskHigh = $metrics['risk_high'] ?? false;
        if ($riskHigh || ($metrics['systemic_risk'] ?? 0) > 0.4) {
            $changes[] = [
                'type' => 'procurement_threshold',
                'action' => 'tighten',
                'reason' => 'Risk level too high',
                'confidence' => 0.9,
            ];
        }

        $growthStagnant = $metrics['growth_stagnant'] ?? false;
        if ($growthStagnant || ($metrics['gdp_growth'] ?? 0) < 0.01) {
            $changes[] = [
                'type' => 'strategy_weights',
                'action' => 'adjust',
                'reason' => 'Growth stagnant',
                'confidence' => 0.75,
            ];
        }

        $capitalVelocity = $metrics['capital_velocity'] ?? 1.0;
        if ($capitalVelocity < 0.6) {
            $changes[] = [
                'type' => 'capital_flow',
                'action' => 'stimulate',
                'reason' => 'Capital velocity too low',
                'confidence' => 0.8,
            ];
        }

        if (empty($changes)) {
            $changes[] = [
                'type' => 'maintain',
                'action' => 'no_change',
                'reason' => 'No metrics triggering mutation',
                'confidence' => 1.0,
            ];
        }

        $mutation['suggested_changes'] = $changes;
        $mutation['confidence'] = $this->calculateAverageConfidence($changes);
        $mutation['completed_at'] = Carbon::now()->toDateTimeString();
        $mutation['applied'] = $this->config['enable_mutation'];

        $this->mutationHistory[] = $mutation;
        $this->updatedAt = Carbon::now();

        Log::info("[CodeMutationEngine] Mutation complete", [
            'mutation_id' => $mutation['mutation_id'],
            'changes_count' => count($changes),
        ]);

        return $mutation;
    }

    protected function calculateAverageConfidence(array $changes): float
    {
        if (empty($changes)) {
            return 0.0;
        }

        $total = array_sum(array_column($changes, 'confidence'));
        return $total / count($changes);
    }

    public function getMutationHistory(): array
    {
        return $this->mutationHistory;
    }

    public function getLatestMutation(): ?array
    {
        return end($this->mutationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'mutation_history_count' => count($this->mutationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Code Mutation Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Mutation History: " . count($this->mutationHistory) . "\n";
        $text .= "Mutation Enabled: " . ($this->config['enable_mutation'] ? 'Yes' : 'No') . "\n";

        $latest = $this->getLatestMutation();
        if ($latest) {
            $text .= "\nLatest Mutation:\n";
            $text .= "  Changes: " . count($latest['suggested_changes']) . "\n";
            $text .= "  Confidence: " . ($latest['confidence'] * 100) . "%\n";
        }

        return $text;
    }
}
