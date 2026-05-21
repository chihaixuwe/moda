<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CrossCompanyLearning
{
    protected string $learningId;
    protected array $config;
    protected array $strategyMesh;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->learningId = uniqid('cross_learning_', true);
        $this->config = array_merge([
            'sharing_rate' => 0.5,
            'learning_threshold' => 0.1,
            'max_shared_strategies' => 10,
        ], $config);
        $this->strategyMesh = [];
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getLearningId(): string
    {
        return $this->learningId;
    }

    public function getStrategyMesh(): array
    {
        return $this->strategyMesh;
    }

    public function getConfig(): array
    {
        return $this->config;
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

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function shareStrategies(Collection $companies): array
    {
        Log::info("[CrossCompanyLearning] Starting strategy sharing", [
            'learning_id' => $this->learningId,
            'company_count' => $companies->count(),
        ]);

        $sharingResult = [
            'learning_id' => $this->learningId,
            'shared_at' => Carbon::now()->toDateTimeString(),
            'strategies_shared' => [],
            'company_updates' => [],
        ];

        $bestStrategies = $this->extractBestStrategies($companies);

        foreach ($companies as &$company) {
            if (mt_rand() / mt_getrandmax() < $this->config['sharing_rate']) {
                $updateResult = $this->shareToCompany($company, $bestStrategies);
                $sharingResult['company_updates'][] = $updateResult;
            }
        }

        $this->updateStrategyMesh($bestStrategies);

        $sharingResult['strategy_mesh'] = $this->strategyMesh;

        $this->metadata['last_sharing'] = $sharingResult;

        Log::info("[CrossCompanyLearning] Strategy sharing complete", [
            'strategies_shared' => count($bestStrategies),
            'companies_updated' => count($sharingResult['company_updates']),
        ]);

        return $sharingResult;
    }

    protected function extractBestStrategies(Collection $companies): Collection
    {
        $sorted = $companies->sortByDesc(function ($company) {
            return $company['performance']['total_profit'];
        });

        $bestCount = (int) ceil($companies->count() * 0.3);

        return $sorted->take($bestCount)->map(function ($company) {
            return [
                'source_company' => $company['name'],
                'source_company_id' => $company['company_id'],
                'genome' => $company['genome'],
                'performance' => $company['performance'],
                'extracted_at' => Carbon::now()->toDateTimeString(),
            ];
        });
    }

    protected function shareToCompany(array &$company, Collection $bestStrategies): array
    {
        if ($bestStrategies->isEmpty()) {
            return [
                'company_id' => $company['company_id'],
                'name' => $company['name'],
                'updated' => false,
                'reason' => 'No strategies available',
            ];
        }

        $sourceStrategy = $bestStrategies->random();
        $sourceGenome = $sourceStrategy['genome'];

        $originalGenome = clone $company['genome'];

        $updatedGenome = $this->blendGenomes($company['genome'], $sourceGenome);

        $company['genome'] = $updatedGenome;

        return [
            'company_id' => $company['company_id'],
            'name' => $company['name'],
            'updated' => true,
            'source_company' => $sourceStrategy['source_company'],
            'original_genome' => $originalGenome->toArray(),
            'updated_genome' => $updatedGenome->toArray(),
        ];
    }

    protected function blendGenomes(CompanyGenome $target, CompanyGenome $source): CompanyGenome
    {
        $blended = clone $target;

        if (mt_rand(0, 1)) {
            $blended->setRiskTolerance(
                ($target->getRiskTolerance() + $source->getRiskTolerance()) / 2
            );
        }

        if (mt_rand(0, 1)) {
            $blended->setGrowthBias(
                ($target->getGrowthBias() + $source->getGrowthBias()) / 2
            );
        }

        if (mt_rand(0, 1)) {
            $blended->setSupplierStrategy($source->getSupplierStrategy());
        }

        if (mt_rand(0, 1)) {
            $blended->setInventoryStrategy($source->getInventoryStrategy());
        }

        if (mt_rand(0, 1)) {
            $blended->setPricingStrategy($source->getPricingStrategy());
        }

        return $blended;
    }

    protected function updateStrategyMesh(Collection $bestStrategies): void
    {
        foreach ($bestStrategies as $strategy) {
            $genomeId = $strategy['genome']->getGenomeId();

            if (!isset($this->strategyMesh[$genomeId])) {
                $this->strategyMesh[$genomeId] = [
                    'genome_id' => $genomeId,
                    'source_companies' => [],
                    'usage_count' => 0,
                    'performance_history' => [],
                    'first_seen' => Carbon::now()->toDateTimeString(),
                ];
            }

            $this->strategyMesh[$genomeId]['source_companies'][] = $strategy['source_company'];
            $this->strategyMesh[$genomeId]['usage_count']++;
            $this->strategyMesh[$genomeId]['performance_history'][] = $strategy['performance'];
        }

        if (count($this->strategyMesh) > $this->config['max_shared_strategies']) {
            uasort($this->strategyMesh, function ($a, $b) {
                return $b['usage_count'] <=> $a['usage_count'];
            });

            $this->strategyMesh = array_slice($this->strategyMesh, 0, $this->config['max_shared_strategies'], true);
        }
    }

    public function getDominantStrategy(): ?array
    {
        if (empty($this->strategyMesh)) {
            return null;
        }

        $dominant = null;
        $maxUsage = 0;

        foreach ($this->strategyMesh as $genomeId => $strategy) {
            if ($strategy['usage_count'] > $maxUsage) {
                $maxUsage = $strategy['usage_count'];
                $dominant = $strategy;
            }
        }

        return $dominant;
    }

    public function getStrategyInsights(): array
    {
        if (empty($this->strategyMesh)) {
            return [
                'insights' => [],
                'dominant_strategy' => null,
            ];
        }

        $dominant = $this->getDominantStrategy();

        $insights = [
            'total_strategies' => count($this->strategyMesh),
            'dominant_strategy' => $dominant,
            'recommendations' => $this->generateRecommendations(),
        ];

        return $insights;
    }

    protected function generateRecommendations(): array
    {
        $recommendations = [];

        if (empty($this->strategyMesh)) {
            return $recommendations;
        }

        $highRiskCount = 0;
        $lowRiskCount = 0;

        foreach ($this->strategyMesh as $strategy) {
            if (isset($strategy['genome'])) {
                $risk = $strategy['genome']->getRiskTolerance();
                if ($risk > 0.7) {
                    $highRiskCount++;
                } elseif ($risk < 0.3) {
                    $lowRiskCount++;
                }
            }
        }

        if ($highRiskCount > $lowRiskCount * 2) {
            $recommendations[] = 'High concentration of high-risk strategies - consider balancing';
        }

        if (count($this->strategyMesh) < 3) {
            $recommendations[] = 'Low strategy diversity - encourage more exploration';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'Strategy mesh looks healthy - continue current approach';
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'learning_id' => $this->learningId,
            'strategy_mesh_count' => count($this->strategyMesh),
            'strategy_mesh' => $this->strategyMesh,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Cross-Company Learning】\n";
        $text .= "Learning ID: {$this->learningId}\n";
        $text .= "Strategy Mesh Count: " . count($this->strategyMesh) . "\n";
        $text .= "Sharing Rate: " . ($this->config['sharing_rate'] * 100) . "%\n";
        $text .= "Max Shared Strategies: {$this->config['max_shared_strategies']}\n";

        $dominant = $this->getDominantStrategy();
        if ($dominant) {
            $text .= "\nDominant Strategy:\n";
            $text .= "  Usage Count: {$dominant['usage_count']}\n";
            $text .= "  Source Companies: " . implode(', ', $dominant['source_companies']) . "\n";
        }

        return $text;
    }
}
