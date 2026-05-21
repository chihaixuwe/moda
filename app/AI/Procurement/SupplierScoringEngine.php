<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SupplierScoringEngine
{
    public const WEIGHT_PRICE = 0.30;
    public const WEIGHT_SPEED = 0.20;
    public const WEIGHT_RELIABILITY = 0.20;
    public const WEIGHT_QUALITY = 0.20;
    public const WEIGHT_AFTERSALES = 0.10;

    protected string $engineId;
    protected array $config;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('supplier_scoring_', true);
        $this->config = array_merge([
            'weight_price' => self::WEIGHT_PRICE,
            'weight_speed' => self::WEIGHT_SPEED,
            'weight_reliability' => self::WEIGHT_RELIABILITY,
            'weight_quality' => self::WEIGHT_QUALITY,
            'weight_aftersales' => self::WEIGHT_AFTERSALES,
            'recommended_threshold' => 80,
        ], $config);
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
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

    public function scoreAll(ProcurementContext $context): array
    {
        Log::info("[SupplierScoringEngine] Starting scoring", [
            'engine_id' => $this->engineId,
            'product_id' => $context->getProductId(),
        ]);

        $supplierOptions = $context->getSupplierOptions();

        if (empty($supplierOptions)) {
            $supplierOptions = $this->getDefaultSuppliers($context);
        }

        $scoredSuppliers = [];

        foreach ($supplierOptions as $supplier) {
            $score = $this->scoreSupplier($supplier);
            $scoredSuppliers[] = $score;
        }

        usort($scoredSuppliers, function ($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });

        $this->metadata['scored_suppliers'] = $scoredSuppliers;

        Log::info("[SupplierScoringEngine] Scoring complete", [
            'supplier_count' => count($scoredSuppliers),
            'top_supplier' => $scoredSuppliers[0]['supplier_id'] ?? 'unknown',
        ]);

        return $scoredSuppliers;
    }

    protected function getDefaultSuppliers(ProcurementContext $context): array
    {
        return [
            [
                'supplier_id' => '1688_supplier_a',
                'supplier_name' => '1688 优质供应商 A',
                'price' => $context->getUnitCost() * 0.95,
                'delivery_days' => 3,
                'reliability' => 0.95,
                'quality_score' => 92,
                'return_rate' => 0.02,
                'platform' => '1688',
            ],
            [
                'supplier_id' => '1688_supplier_b',
                'supplier_name' => '1688 供应商 B',
                'price' => $context->getUnitCost() * 0.90,
                'delivery_days' => 5,
                'reliability' => 0.88,
                'quality_score' => 85,
                'return_rate' => 0.05,
                'platform' => '1688',
            ],
            [
                'supplier_id' => 'factory_erp',
                'supplier_name' => '工厂 ERP 系统',
                'price' => $context->getUnitCost() * 1.00,
                'delivery_days' => 2,
                'reliability' => 0.98,
                'quality_score' => 95,
                'return_rate' => 0.01,
                'platform' => 'erp',
            ],
        ];
    }

    protected function scoreSupplier(array $supplier): array
    {
        $priceScore = $this->calculatePriceScore($supplier);
        $speedScore = $this->calculateSpeedScore($supplier);
        $reliabilityScore = $this->calculateReliabilityScore($supplier);
        $qualityScore = $this->calculateQualityScore($supplier);
        $aftersalesScore = $this->calculateAftersalesScore($supplier);

        $totalScore = $this->calculateWeightedTotal(
            $priceScore,
            $speedScore,
            $reliabilityScore,
            $qualityScore,
            $aftersalesScore
        );

        $recommended = $totalScore >= $this->config['recommended_threshold'];

        return [
            'supplier_id' => $supplier['supplier_id'] ?? 'unknown',
            'supplier_name' => $supplier['supplier_name'] ?? 'Unknown',
            'platform' => $supplier['platform'] ?? 'unknown',
            'total_score' => round($totalScore, 1),
            'price_score' => round($priceScore, 1),
            'speed_score' => round($speedScore, 1),
            'reliability_score' => round($reliabilityScore, 1),
            'quality_score' => round($qualityScore, 1),
            'aftersales_score' => round($aftersalesScore, 1),
            'recommended' => $recommended,
            'raw_data' => $supplier,
            'scored_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculatePriceScore(array $supplier): float
    {
        $price = $supplier['price'] ?? 100;

        $minPrice = 80;
        $maxPrice = 120;

        if ($price <= $minPrice) {
            return 100;
        } elseif ($price >= $maxPrice) {
            return 50;
        } else {
            $range = $maxPrice - $minPrice;
            $score = 100 - (($price - $minPrice) / $range) * 50;
            return max(50, min(100, $score));
        }
    }

    protected function calculateSpeedScore(array $supplier): float
    {
        $deliveryDays = $supplier['delivery_days'] ?? 5;

        if ($deliveryDays <= 2) {
            return 100;
        } elseif ($deliveryDays <= 4) {
            return 85;
        } elseif ($deliveryDays <= 7) {
            return 70;
        } elseif ($deliveryDays <= 14) {
            return 50;
        } else {
            return 30;
        }
    }

    protected function calculateReliabilityScore(array $supplier): float
    {
        $reliability = $supplier['reliability'] ?? 0.8;

        return $reliability * 100;
    }

    protected function calculateQualityScore(array $supplier): float
    {
        $qualityScore = $supplier['quality_score'] ?? 80;

        return $qualityScore;
    }

    protected function calculateAftersalesScore(array $supplier): float
    {
        $returnRate = $supplier['return_rate'] ?? 0.05;

        if ($returnRate <= 0.02) {
            return 100;
        } elseif ($returnRate <= 0.05) {
            return 80;
        } elseif ($returnRate <= 0.10) {
            return 60;
        } else {
            return 40;
        }
    }

    protected function calculateWeightedTotal(
        float $priceScore,
        float $speedScore,
        float $reliabilityScore,
        float $qualityScore,
        float $aftersalesScore
    ): float {
        return (
            $priceScore * $this->config['weight_price'] +
            $speedScore * $this->config['weight_speed'] +
            $reliabilityScore * $this->config['weight_reliability'] +
            $qualityScore * $this->config['weight_quality'] +
            $aftersalesScore * $this->config['weight_aftersales']
        );
    }

    public function getBestSupplier(array $scoredSuppliers): ?array
    {
        $recommendedSuppliers = array_filter($scoredSuppliers, function ($s) {
            return $s['recommended'] ?? false;
        });

        if (empty($recommendedSuppliers)) {
            return $scoredSuppliers[0] ?? null;
        }

        return $recommendedSuppliers[0] ?? null;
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
        $text = "【Supplier Scoring Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Price Weight: " . ($this->config['weight_price'] * 100) . "%\n";
        $text .= "Speed Weight: " . ($this->config['weight_speed'] * 100) . "%\n";
        $text .= "Reliability Weight: " . ($this->config['weight_reliability'] * 100) . "%\n";
        $text .= "Quality Weight: " . ($this->config['weight_quality'] * 100) . "%\n";
        $text .= "Aftersales Weight: " . ($this->config['weight_aftersales'] * 100) . "%\n";
        $text .= "Recommended Threshold: {$this->config['recommended_threshold']}分\n";
        return $text;
    }
}
