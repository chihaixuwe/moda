<?php

namespace App\AI\Evolution;

use App\AI\Core\AutonomousCompanyKernel;
use App\AI\Core\CompanyState;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MultiCompanyKernel
{
    protected string $ecosystemId;
    protected Collection $companies;
    protected MarketSimulator $market;
    protected StrategyEvolutionEngine $evolutionEngine;
    protected CrossCompanyLearning $crossLearning;
    protected array $config;
    protected array $metadata;
    protected int $generation;

    public function __construct(
        MarketSimulator $market = null,
        StrategyEvolutionEngine $evolutionEngine = null,
        CrossCompanyLearning $crossLearning = null,
        array $config = []
    ) {
        $this->ecosystemId = uniqid('multi_company_', true);
        $this->companies = collect();
        $this->market = $market ?? MarketSimulator::make();
        $this->evolutionEngine = $evolutionEngine ?? StrategyEvolutionEngine::make();
        $this->crossLearning = $crossLearning ?? CrossCompanyLearning::make();
        $this->config = array_merge([
            'company_count' => 3,
            'days_per_generation' => 30,
            'max_generations' => 10,
        ], $config);
        $this->metadata = [];
        $this->generation = 1;
    }

    public static function make(
        MarketSimulator $market = null,
        StrategyEvolutionEngine $evolutionEngine = null,
        CrossCompanyLearning $crossLearning = null,
        array $config = []
    ): self {
        if (is_array($market)) {
            $config = $market;
            $market = null;
        }
        return new self($market, $evolutionEngine, $crossLearning, $config);
    }

    public function getEcosystemId(): string
    {
        return $this->ecosystemId;
    }

    public function getCompanies(): Collection
    {
        return $this->companies;
    }

    public function getMarket(): MarketSimulator
    {
        return $this->market;
    }

    public function getEvolutionEngine(): StrategyEvolutionEngine
    {
        return $this->evolutionEngine;
    }

    public function getCrossLearning(): CrossCompanyLearning
    {
        return $this->crossLearning;
    }

    public function getGeneration(): int
    {
        return $this->generation;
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

    public function initialize(): self
    {
        Log::info("[MultiCompanyKernel] Initializing ecosystem", [
            'ecosystem_id' => $this->ecosystemId,
            'company_count' => $this->config['company_count'],
        ]);

        $this->companies = collect();

        $genomes = [
            CompanyGenome::aggressive(),
            CompanyGenome::conservative(),
            CompanyGenome::balanced(),
        ];

        for ($i = 0; $i < $this->config['company_count']; $i++) {
            $genome = $genomes[$i % count($genomes)];
            $company = $this->createCompany(
                "Company " . chr(65 + $i),
                $genome
            );
            $this->companies->push($company);
        }

        $this->metadata['initialized_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['initial_companies'] = $this->companies->map(function ($c) {
            return $c['name'];
        })->toArray();

        Log::info("[MultiCompanyKernel] Ecosystem initialized", [
            'company_count' => $this->companies->count(),
        ]);

        return $this;
    }

    protected function createCompany(string $name, CompanyGenome $genome): array
    {
        return [
            'company_id' => uniqid('company_', true),
            'name' => $name,
            'genome' => $genome,
            'state' => CompanyState::make([
                'mode' => CompanyState::MODE_AUTONOMOUS,
            ]),
            'performance' => [
                'total_profit' => 0,
                'total_revenue' => 0,
                'inventory_turnover' => 0,
                'cash_flow' => 100000,
                'market_share' => 1.0 / $this->config['company_count'],
            ],
            'history' => [],
            'generation' => $this->generation,
        ];
    }

    public function runGeneration(): array
    {
        Log::info("[MultiCompanyKernel] Starting generation {$this->generation}", [
            'ecosystem_id' => $this->ecosystemId,
            'days' => $this->config['days_per_generation'],
        ]);

        $this->market->reset();

        $generationResults = [
            'generation' => $this->generation,
            'started_at' => Carbon::now()->toDateTimeString(),
            'days' => [],
            'company_performance' => [],
        ];

        for ($day = 1; $day <= $this->config['days_per_generation']; $day++) {
            $dayResults = $this->runDay($day);
            $generationResults['days'][] = $dayResults;
        }

        foreach ($this->companies as $company) {
            $generationResults['company_performance'][] = [
                'company_id' => $company['company_id'],
                'name' => $company['name'],
                'performance' => $company['performance'],
                'genome' => $company['genome']->toArray(),
            ];
        }

        $generationResults['completed_at'] = Carbon::now()->toDateTimeString();

        $this->metadata['last_generation'] = $generationResults;

        Log::info("[MultiCompanyKernel] Generation {$this->generation} complete", [
            'company_count' => $this->companies->count(),
        ]);

        return $generationResults;
    }

    protected function runDay(int $day): array
    {
        $marketState = $this->market->tick();

        $dayResults = [
            'day' => $day,
            'market' => $marketState,
            'company_actions' => [],
        ];

        foreach ($this->companies as &$company) {
            $companyResult = $this->runCompanyDay($company, $marketState);
            $dayResults['company_actions'][] = $companyResult;
        }

        return $dayResults;
    }

    protected function runCompanyDay(array &$company, array $marketState): array
    {
        $signals = $this->buildCompanySignals($company, $marketState);

        $profit = $this->simulateProfit($company, $marketState);
        $company['performance']['total_profit'] += $profit;
        $company['performance']['total_revenue'] += $profit * 1.5;
        $company['performance']['cash_flow'] += $profit;

        $marketShare = $this->calculateMarketShare($company);
        $company['performance']['market_share'] = $marketShare;

        $company['history'][] = [
            'day' => $this->market->getDay(),
            'profit' => $profit,
            'market_share' => $marketShare,
        ];

        return [
            'company_id' => $company['company_id'],
            'name' => $company['name'],
            'profit' => $profit,
            'market_share' => $marketShare,
        ];
    }

    protected function buildCompanySignals(array $company, array $marketState): array
    {
        $genome = $company['genome'];

        return [
            'cash_flow' => $company['performance']['cash_flow'],
            'market_demand' => $marketState['demand_multiplier'],
            'price_fluctuation' => $marketState['price_fluctuation'],
            'risk_tolerance' => $genome->getRiskTolerance(),
            'growth_bias' => $genome->getGrowthBias(),
        ];
    }

    protected function simulateProfit(array $company, array $marketState): float
    {
        $genome = $company['genome'];
        $baseProfit = 1000;

        $demandMultiplier = $marketState['demand_multiplier'];
        $priceFluctuation = $marketState['price_fluctuation'];

        $riskTolerance = $genome->getRiskTolerance();
        $growthBias = $genome->getGrowthBias();

        $profit = $baseProfit
            * $demandMultiplier
            * (1 + $priceFluctuation)
            * (0.5 + $riskTolerance * 0.5)
            * (0.5 + $growthBias * 0.5);

        $randomFactor = 0.9 + (mt_rand() / mt_getrandmax()) * 0.2;
        $profit *= $randomFactor;

        return round($profit, 2);
    }

    protected function calculateMarketShare(array $company): float
    {
        $totalPerformance = $this->companies->sum(function ($c) {
            return $c['performance']['total_profit'];
        });

        if ($totalPerformance <= 0) {
            return 1.0 / $this->companies->count();
        }

        return $company['performance']['total_profit'] / $totalPerformance;
    }

    public function evolve(): array
    {
        Log::info("[MultiCompanyKernel] Starting evolution", [
            'generation' => $this->generation,
        ]);

        $evolutionResult = $this->evolutionEngine->evolve($this->companies);

        $this->crossLearning->shareStrategies($this->companies);

        $this->companies = $evolutionResult['new_companies'];
        $this->generation++;

        $this->metadata['evolution_result'] = $evolutionResult;

        Log::info("[MultiCompanyKernel] Evolution complete", [
            'new_generation' => $this->generation,
        ]);

        return $evolutionResult;
    }

    public function runFullEvolution(): array
    {
        Log::info("[MultiCompanyKernel] Starting full evolution", [
            'max_generations' => $this->config['max_generations'],
        ]);

        $fullResults = [
            'ecosystem_id' => $this->ecosystemId,
            'started_at' => Carbon::now()->toDateTimeString(),
            'generations' => [],
        ];

        for ($gen = 1; $gen <= $this->config['max_generations']; $gen++) {
            $generationResult = $this->runGeneration();
            $fullResults['generations'][] = $generationResult;

            if ($gen < $this->config['max_generations']) {
                $this->evolve();
            }
        }

        $fullResults['completed_at'] = Carbon::now()->toDateTimeString();
        $fullResults['final_generation'] = $this->generation;

        $this->metadata['full_evolution'] = $fullResults;

        Log::info("[MultiCompanyKernel] Full evolution complete", [
            'total_generations' => count($fullResults['generations']),
        ]);

        return $fullResults;
    }

    public function toArray(): array
    {
        return [
            'ecosystem_id' => $this->ecosystemId,
            'generation' => $this->generation,
            'company_count' => $this->companies->count(),
            'companies' => $this->companies->map(function ($c) {
                return [
                    'company_id' => $c['company_id'],
                    'name' => $c['name'],
                    'performance' => $c['performance'],
                    'genome' => $c['genome']->toArray(),
                ];
            })->toArray(),
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Multi-Company Kernel】\n";
        $text .= "Ecosystem ID: {$this->ecosystemId}\n";
        $text .= "Generation: {$this->generation}\n";
        $text .= "Company Count: {$this->companies->count()}\n";
        $text .= "Days/Generation: {$this->config['days_per_generation']}\n";
        $text .= "Max Generations: {$this->config['max_generations']}\n";

        $text .= "\nCompanies:\n";
        foreach ($this->companies as $company) {
            $text .= "  - {$company['name']}\n";
            $text .= "      Profit: ¥{$company['performance']['total_profit']}\n";
            $text .= "      Market Share: " . round($company['performance']['market_share'] * 100, 1) . "%\n";
        }

        return $text;
    }
}
