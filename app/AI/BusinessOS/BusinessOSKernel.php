<?php

namespace App\AI\BusinessOS;

use App\AI\BusinessOS\Data\MarketDataService;
use App\AI\BusinessOS\Data\InventoryDataService;
use App\AI\BusinessOS\Data\FinancialDataService;
use App\AI\BusinessOS\Intelligence\BusinessDecisionEngine;
use App\AI\BusinessOS\Intelligence\RiskEvaluator;
use App\AI\BusinessOS\Execution\ActionExecutor;
use App\AI\BusinessOS\Feedback\ProfitAnalyzer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BusinessOSKernel
{
    protected string $kernelId;
    protected MarketDataService $marketData;
    protected InventoryDataService $inventoryData;
    protected FinancialDataService $financialData;
    protected BusinessDecisionEngine $decisionEngine;
    protected RiskEvaluator $riskEvaluator;
    protected ActionExecutor $actionExecutor;
    protected ProfitAnalyzer $profitAnalyzer;
    protected array $config;
    protected array $cycleHistory;
    protected int $cycleCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        MarketDataService $marketData = null,
        InventoryDataService $inventoryData = null,
        FinancialDataService $financialData = null,
        BusinessDecisionEngine $decisionEngine = null,
        RiskEvaluator $riskEvaluator = null,
        ActionExecutor $actionExecutor = null,
        ProfitAnalyzer $profitAnalyzer = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('business_os_', true);
        $this->marketData = $marketData ?? MarketDataService::make();
        $this->inventoryData = $inventoryData ?? InventoryDataService::make();
        $this->financialData = $financialData ?? FinancialDataService::make();
        $this->decisionEngine = $decisionEngine ?? BusinessDecisionEngine::make();
        $this->riskEvaluator = $riskEvaluator ?? RiskEvaluator::make();
        $this->actionExecutor = $actionExecutor ?? ActionExecutor::make();
        $this->profitAnalyzer = $profitAnalyzer ?? ProfitAnalyzer::make();
        $this->config = array_merge([
            'cycle_name' => 'daily',
            'dry_run' => true,
            'enable_risk_check' => true,
            'enable_learning' => true,
        ], $config);
        $this->cycleHistory = [];
        $this->cycleCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        MarketDataService $marketData = null,
        InventoryDataService $inventoryData = null,
        FinancialDataService $financialData = null,
        BusinessDecisionEngine $decisionEngine = null,
        RiskEvaluator $riskEvaluator = null,
        ActionExecutor $actionExecutor = null,
        ProfitAnalyzer $profitAnalyzer = null,
        array $config = []
    ): self {
        return new self($marketData, $inventoryData, $financialData, $decisionEngine, $riskEvaluator, $actionExecutor, $profitAnalyzer, $config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function runDailyCycle(): array
    {
        $this->cycleCount++;

        Log::info("[BusinessOSKernel] Starting daily cycle #{$this->cycleCount}", [
            'kernel_id' => $this->kernelId,
        ]);

        $cycleResult = [
            'cycle_id' => uniqid('cycle_', true),
            'cycle_number' => $this->cycleCount,
            'started_at' => Carbon::now()->toDateTimeString(),
            'dry_run' => $this->config['dry_run'],
        ];

        try {
            $cycleResult['phase_1_data'] = $this->collectData();
            $cycleResult['phase_2_decision'] = $this->decisionEngine->decide($cycleResult['phase_1_data']);
            
            if ($this->config['enable_risk_check']) {
                $cycleResult['phase_3_risk'] = $this->riskEvaluator->validate(
                    $cycleResult['phase_2_decision'],
                    $cycleResult['phase_1_data']['financial'] ?? []
                );
            }

            $cycleResult['phase_4_execution'] = $this->actionExecutor->execute(
                $cycleResult['phase_2_decision'],
                $cycleResult['phase_3_risk'] ?? []
            );

            if ($this->config['enable_learning']) {
                $cycleResult['phase_5_analysis'] = $this->profitAnalyzer->analyze(
                    $cycleResult['phase_1_data'],
                    $cycleResult['phase_2_decision'],
                    $cycleResult['phase_4_execution']
                );
            }

            $cycleResult['status'] = 'completed';
            $cycleResult['success'] = true;
            $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[BusinessOSKernel] Cycle failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $cycleResult['status'] = 'failed';
            $cycleResult['error'] = $e->getMessage();
            $cycleResult['success'] = false;
            $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->cycleHistory[] = $cycleResult;
        $this->updatedAt = Carbon::now();

        Log::info("[BusinessOSKernel] Cycle #{$this->cycleCount} complete", [
            'success' => $cycleResult['success'] ?? false,
        ]);

        return $cycleResult;
    }

    protected function collectData(): array
    {
        return [
            'market' => $this->marketData->collect(),
            'inventory' => $this->inventoryData->collect(),
            'financial' => $this->financialData->collect(),
        ];
    }

    public function getCycleHistory(): array
    {
        return $this->cycleHistory;
    }

    public function getLatestCycle(): ?array
    {
        return end($this->cycleHistory) ?: null;
    }

    public function getCycleCount(): int
    {
        return $this->cycleCount;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'cycle_count' => $this->cycleCount,
            'cycle_history_count' => count($this->cycleHistory),
            'market_data_service' => $this->marketData->toArray(),
            'inventory_data_service' => $this->inventoryData->toArray(),
            'financial_data_service' => $this->financialData->toArray(),
            'decision_engine' => $this->decisionEngine->toArray(),
            'risk_evaluator' => $this->riskEvaluator->toArray(),
            'action_executor' => $this->actionExecutor->toArray(),
            'profit_analyzer' => $this->profitAnalyzer->toArray(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  ⚙️ Business OS Kernel\n";
        $text .= "  (自动经营操作系统)\n";
        $text .= "========================================\n\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Cycle Count: {$this->cycleCount}\n";
        $text .= "Dry Run: " . ($this->config['dry_run'] ? 'Yes' : 'No') . "\n\n";

        $text .= "--- Data Services ---\n";
        $text .= $this->marketData->toText();
        $text .= $this->inventoryData->toText();
        $text .= $this->financialData->toText() . "\n";

        $text .= "--- Intelligence Layer ---\n";
        $text .= $this->decisionEngine->toText();
        $text .= $this->riskEvaluator->toText() . "\n";

        $text .= "--- Execution Layer ---\n";
        $text .= $this->actionExecutor->toText() . "\n";

        $text .= "--- Feedback Layer ---\n";
        $text .= $this->profitAnalyzer->toText() . "\n";

        $text .= "========================================\n";
        $text .= "  Autonomous Business OS = 数据 + 决策 + 执行 + 学习 闭环\n";
        $text .= "========================================\n";

        return $text;
    }
}
