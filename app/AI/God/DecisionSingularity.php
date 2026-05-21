<?php

namespace App\AI\God;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DecisionSingularity
{
    protected string $singularityId;
    protected array $config;
    protected array $generationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->singularityId = uniqid('decision_singularity_', true);
        $this->config = array_merge([
            'path_count' => 4,
            'simulation_depth' => 50,
        ], $config);
        $this->generationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSingularityId(): string
    {
        return $this->singularityId;
    }

    public function generate(array $reality): array
    {
        Log::info("[DecisionSingularity] Starting decision generation", [
            'singularity_id' => $this->singularityId,
        ]);

        $generationResult = [
            'generation_id' => uniqid('gen_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
            'reality_snapshot' => $reality,
        ];

        $paths = [
            'path_a_growth' => $this->simulate($reality, 'aggressive_growth'),
            'path_b_stable' => $this->simulate($reality, 'stable'),
            'path_c_crisis' => $this->simulate($reality, 'risk_reduction'),
            'path_d_expansion' => $this->simulate($reality, 'global_expansion'),
        ];

        $generationResult['paths'] = $paths;
        $generationResult['completed_at'] = Carbon::now()->toDateTimeString();

        $this->generationHistory[] = $generationResult;
        $this->updatedAt = Carbon::now();

        Log::info("[DecisionSingularity] Decision generation complete", [
            'generation_id' => $generationResult['generation_id'],
            'paths_count' => count($paths),
        ]);

        return $paths;
    }

    protected function simulate(array $reality, string $mode): array
    {
        $baseRisk = $reality['risk']['global_risk_index'] ?? 0.4;
        $baseGrowth = $reality['economy']['global_growth_rate'] ?? 0.03;

        $growthMultiplier = 1.0;
        $riskMultiplier = 1.0;
        $stabilityMultiplier = 1.0;
        $description = '';

        switch ($mode) {
            case 'aggressive_growth':
                $growthMultiplier = 1.5;
                $riskMultiplier = 1.3;
                $stabilityMultiplier = 0.8;
                $description = 'Aggressive growth strategy with higher risk tolerance';
                break;
            case 'stable':
                $growthMultiplier = 1.0;
                $riskMultiplier = 1.0;
                $stabilityMultiplier = 1.0;
                $description = 'Balanced strategy focusing on stability and moderate growth';
                break;
            case 'risk_reduction':
                $growthMultiplier = 0.7;
                $riskMultiplier = 0.6;
                $stabilityMultiplier = 1.3;
                $description = 'Conservative strategy prioritizing risk reduction';
                break;
            case 'global_expansion':
                $growthMultiplier = 1.3;
                $riskMultiplier = 1.2;
                $stabilityMultiplier = 0.9;
                $description = 'Expansionary strategy focusing on global market penetration';
                break;
        }

        return [
            'mode' => $mode,
            'description' => $description,
            'projected_growth' => $baseGrowth * $growthMultiplier,
            'risk_score' => min(0.95, $baseRisk * $riskMultiplier),
            'stability_score' => max(0.05, 0.7 * $stabilityMultiplier),
            'simulation_depth' => $this->config['simulation_depth'],
            'projected_outcomes' => [
                '1_year' => [
                    'gdp_growth' => $baseGrowth * $growthMultiplier,
                    'risk_level' => $baseRisk * $riskMultiplier,
                ],
                '5_year' => [
                    'gdp_growth' => $baseGrowth * $growthMultiplier * 1.1,
                    'risk_level' => $baseRisk * $riskMultiplier * 0.95,
                ],
                '10_year' => [
                    'gdp_growth' => $baseGrowth * $growthMultiplier * 1.2,
                    'risk_level' => $baseRisk * $riskMultiplier * 0.9,
                ],
            ],
            'recommended_actions' => $this->generateRecommendedActions($mode),
        ];
    }

    protected function generateRecommendedActions(string $mode): array
    {
        return match ($mode) {
            'aggressive_growth' => [
                'increase_market_investment',
                'expand_supplier_network',
                'accelerate_rnd_spending',
            ],
            'stable' => [
                'maintain_current_inventory',
                'diversify_suppliers',
                'balance_capital_allocation',
            ],
            'risk_reduction' => [
                'build_strategic_inventory',
                'reduce_debt_exposure',
                'increase_cash_reserves',
            ],
            'global_expansion' => [
                'enter_new_markets',
                'establish_regional_hubs',
                'develop_local_partnerships',
            ],
            default => [],
        };
    }

    public function getGenerationHistory(): array
    {
        return $this->generationHistory;
    }

    public function getLatestGeneration(): ?array
    {
        return end($this->generationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'singularity_id' => $this->singularityId,
            'config' => $this->config,
            'generation_history_count' => count($this->generationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Decision Singularity】\n";
        $text .= "Singularity ID: {$this->singularityId}\n";
        $text .= "Path Count: {$this->config['path_count']}\n";
        $text .= "Generation History: " . count($this->generationHistory) . "\n";

        return $text;
    }
}
