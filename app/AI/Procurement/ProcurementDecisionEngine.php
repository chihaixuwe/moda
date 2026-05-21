<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcurementDecisionEngine
{
    protected string $engineId;
    protected DemandForecastEngine $forecastEngine;
    protected SupplierScoringEngine $scoringEngine;
    protected PurchaseOptimizer $optimizer;
    protected array $config;
    protected array $metadata;

    public function __construct(
        DemandForecastEngine $forecastEngine = null,
        SupplierScoringEngine $scoringEngine = null,
        PurchaseOptimizer $optimizer = null,
        array $config = []
    ) {
        $this->engineId = uniqid('procurement_decision_', true);
        $this->forecastEngine = $forecastEngine ?? DemandForecastEngine::make();
        $this->scoringEngine = $scoringEngine ?? SupplierScoringEngine::make();
        $this->optimizer = $optimizer ?? PurchaseOptimizer::make();
        $this->config = array_merge([
            'min_confidence_score' => 0.6,
            'min_recommended_quantity' => 50,
            'risk_tolerance' => 0.5,
        ], $config);
        $this->metadata = [];
    }

    public static function make(
        DemandForecastEngine $forecastEngine = null,
        SupplierScoringEngine $scoringEngine = null,
        PurchaseOptimizer $optimizer = null,
        array $config = []
    ): self {
        return new self($forecastEngine, $scoringEngine, $optimizer, $config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function getForecastEngine(): DemandForecastEngine
    {
        return $this->forecastEngine;
    }

    public function getScoringEngine(): SupplierScoringEngine
    {
        return $this->scoringEngine;
    }

    public function getOptimizer(): PurchaseOptimizer
    {
        return $this->optimizer;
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

    public function decide(ProcurementContext $context): array
    {
        $this->metadata = [];

        Log::info("[ProcurementDecisionEngine] Starting decision", [
            'engine_id' => $this->engineId,
            'product_id' => $context->getProductId(),
        ]);

        $demand = $this->forecastEngine->predict($context);
        $this->metadata['demand_forecast'] = $demand;

        $supplierScores = $this->scoringEngine->scoreAll($context);
        $this->metadata['supplier_scores'] = $supplierScores;

        $bestSupplier = $this->scoringEngine->getBestSupplier($supplierScores);
        $this->metadata['best_supplier'] = $bestSupplier;

        $optimization = $this->optimizer->optimize($context, $demand, $bestSupplier);
        $this->metadata['optimization'] = $optimization;

        $risk = $this->calculateRisk($context, $demand, $bestSupplier, $optimization);
        $this->metadata['risk_analysis'] = $risk;

        $decision = $this->buildDecision($context, $demand, $bestSupplier, $optimization, $risk);

        $this->metadata['final_decision'] = $decision;
        $this->metadata['decision_made_at'] = Carbon::now()->toDateTimeString();

        Log::info("[ProcurementDecisionEngine] Decision complete", [
            'should_purchase' => $decision['should_purchase'],
            'recommended_quantity' => $decision['recommended_quantity'],
        ]);

        return $decision;
    }

    protected function buildDecision(
        ProcurementContext $context,
        array $demand,
        array $bestSupplier,
        array $optimization,
        array $risk
    ): array {
        $shouldPurchase = $this->shouldPurchase($context, $demand, $optimization, $risk);

        $recommendedQuantity = $shouldPurchase
            ? $optimization['optimal_quantity'] ?? 0
            : 0;

        $confidenceScore = $this->calculateConfidence($context, $demand, $risk);

        $reason = $this->generateReason($context, $demand, $optimization, $risk, $shouldPurchase);

        $riskFactors = $this->extractRiskFactors($risk);

        $expectedProfitImpact = $optimization['expected_profit'] ?? 0;

        return [
            'decision_id' => uniqid('procurement_decision_', true),
            'product_id' => $context->getProductId(),
            'product_name' => $context->getProductName(),
            'sku' => $context->getSku(),
            'should_purchase' => $shouldPurchase,
            'recommended_quantity' => $recommendedQuantity,
            'confidence_score' => round($confidenceScore, 2),
            'reason' => $reason,
            'risk_factors' => $riskFactors,
            'selected_supplier' => $bestSupplier,
            'expected_profit_impact' => round($expectedProfitImpact, 2),
            'context_summary' => $context->toArray(),
            'demand_forecast' => $demand,
            'optimization' => $optimization,
            'risk_analysis' => $risk,
            'engine_id' => $this->engineId,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function shouldPurchase(
        ProcurementContext $context,
        array $demand,
        array $optimization,
        array $risk
    ): bool {
        $isLowStock = $context->isLowStock();
        $needsReorder = $context->needsReorder();
        $isHotProduct = $demand['is_hot_product'] ?? false;
        $daysUntilStockout = $demand['days_until_stockout'] ?? 999;
        $riskScore = $risk['risk_score'] ?? 0;
        $riskTolerance = $this->config['risk_tolerance'];

        $minQuantity = $optimization['optimal_quantity'] ?? 0;
        $hasMinQuantity = $minQuantity >= $this->config['min_recommended_quantity'];

        if ($riskScore > $riskTolerance && !$isLowStock) {
            return false;
        }

        if ($isLowStock) {
            return true;
        }

        if ($needsReorder && $hasMinQuantity) {
            return true;
        }

        if ($isHotProduct && $daysUntilStockout < 30) {
            return true;
        }

        if ($daysUntilStockout < 14) {
            return true;
        }

        return false;
    }

    protected function calculateRisk(
        ProcurementContext $context,
        array $demand,
        array $bestSupplier,
        array $optimization
    ): array {
        $cashAvailable = $context->getCashAvailable();
        $totalCost = $optimization['total_cost'] ?? 0;
        $cashUsageRatio = $cashAvailable > 0 ? $totalCost / $cashAvailable : 1;

        $stockoutRisk = $demand['is_hot_product'] ?? false
            ? 0.3
            : 0.1;

        $supplierRisk = 1 - (($bestSupplier['reliability_score'] ?? 80) / 100);

        $demandRisk = 1 - ($demand['confidence'] ?? 0.7);

        $overallRisk = (
            $cashUsageRatio * 0.4 +
            $stockoutRisk * 0.2 +
            $supplierRisk * 0.2 +
            $demandRisk * 0.2
        );

        return [
            'overall_risk' => round($overallRisk, 2),
            'cash_usage_ratio' => round($cashUsageRatio, 2),
            'stockout_risk' => round($stockoutRisk, 2),
            'supplier_risk' => round($supplierRisk, 2),
            'demand_risk' => round($demandRisk, 2),
        ];
    }

    protected function calculateConfidence(
        ProcurementContext $context,
        array $demand,
        array $risk
    ): float {
        $dataConfidence = $demand['confidence'] ?? 0.5;
        $riskScore = $risk['overall_risk'] ?? 0.5;

        $confidence = $dataConfidence * (1 - $riskScore * 0.5);

        return max(0.1, min(0.99, $confidence));
    }

    protected function generateReason(
        ProcurementContext $context,
        array $demand,
        array $optimization,
        array $risk,
        bool $shouldPurchase
    ): string {
        $reasons = [];

        if ($context->isLowStock()) {
            $reasons[] = "库存低于安全库存";
        }

        if ($context->needsReorder()) {
            $reasons[] = "库存低于补货点";
        }

        if ($demand['is_hot_product'] ?? false) {
            $reasons[] = "热销商品";
        }

        $daysUntilStockout = $demand['days_until_stockout'] ?? 999;
        if ($daysUntilStockout < 14) {
            $reasons[] = "{$daysUntilStockout}天内将断货";
        }

        if (empty($reasons)) {
            $reasons[] = "库存充足";
        }

        return implode(" + ", $reasons);
    }

    protected function extractRiskFactors(array $risk): array
    {
        $factors = [];

        if ($risk['cash_usage_ratio'] ?? 0 > 0.5) {
            $factors[] = ['type' => 'cashflow', 'severity' => 'high', 'message' => '现金流使用超过50%'];
        }

        if ($risk['supplier_risk'] ?? 0 > 0.3) {
            $factors[] = ['type' => 'supplier', 'severity' => 'medium', 'message' => '供应商可靠性较低'];
        }

        if ($risk['demand_risk'] ?? 0 > 0.4) {
            $factors[] = ['type' => 'demand', 'severity' => 'medium', 'message' => '需求预测不确定性较高'];
        }

        return $factors;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Procurement Decision Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Min Confidence Score: {$this->config['min_confidence_score']}\n";
        $text .= "Min Recommended Qty: {$this->config['min_recommended_quantity']}\n";
        $text .= "Risk Tolerance: {$this->config['risk_tolerance']}\n";
        return $text;
    }
}
