<?php

namespace App\AI\MetaCognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class UncertaintyEstimator
{
    protected string $estimatorId;
    protected array $uncertaintyHistory;
    protected array $confidenceCalibration;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const UNCERTAINTY_TYPE_DATA = 'data_uncertainty';
    public const UNCERTAINTY_TYPE_MODEL = 'model_uncertainty';
    public const UNCERTAINTY_TYPE_EPISTEMIC = 'epistemic_uncertainty';
    public const UNCERTAINTY_TYPE_ALEATORIC = 'aleatoric_uncertainty';

    public const CONFIDENCE_VERY_HIGH = 'very_high';
    public const CONFIDENCE_HIGH = 'high';
    public const CONFIDENCE_MEDIUM = 'medium';
    public const CONFIDENCE_LOW = 'low';
    public const CONFIDENCE_VERY_LOW = 'very_low';

    public function __construct()
    {
        $this->estimatorId = uniqid('uncertainty_', true);
        $this->uncertaintyHistory = [];
        $this->confidenceCalibration = $this->initializeCalibration();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeCalibration(): array
    {
        return [
            'temperature' => 1.0,
            'calibration_samples' => 0,
            'average_calibration_error' => 0.1,
            'last_calibration' => null,
        ];
    }

    public function estimateUncertainty(array $executionResult, array $metaResult): array
    {
        $estimateId = uniqid('estimate_', true);

        Log::info('[UncertaintyEstimator] Starting uncertainty estimation', [
            'estimate_id' => $estimateId,
        ]);

        $estimate = [
            'estimate_id' => $estimateId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'execution_result' => $executionResult,
            'meta_result' => $metaResult,
            'overall_uncertainty' => 0.0,
            'confidence_level' => self::CONFIDENCE_HIGH,
            'uncertainty_types' => [],
            'recommendation' => '',
            'should_proceed' => true,
            'human_advice_recommended' => false,
        ];

        $estimate['uncertainty_types'][self::UNCERTAINTY_TYPE_DATA] = $this->estimateDataUncertainty($executionResult);
        $estimate['uncertainty_types'][self::UNCERTAINTY_TYPE_MODEL] = $this->estimateModelUncertainty($executionResult);
        $estimate['uncertainty_types'][self::UNCERTAINTY_TYPE_EPISTEMIC] = $this->estimateEpistemicUncertainty($executionResult, $metaResult);
        $estimate['uncertainty_types'][self::UNCERTAINTY_TYPE_ALEATORIC] = $this->estimateAleatoricUncertainty($executionResult);

        $estimate['overall_uncertainty'] = $this->aggregateUncertainty($estimate['uncertainty_types']);
        $estimate['confidence_level'] = $this->uncertaintyToConfidence($estimate['overall_uncertainty']);
        $estimate['should_proceed'] = $estimate['overall_uncertainty'] < 0.7;
        $estimate['human_advice_recommended'] = $estimate['overall_uncertainty'] > 0.5;
        $estimate['recommendation'] = $this->generateRecommendation($estimate);

        $this->recordEstimate($estimate);
        $this->updateCalibration($estimate);

        Log::info('[UncertaintyEstimator] Uncertainty estimation complete', [
            'estimate_id' => $estimateId,
            'overall_uncertainty' => $estimate['overall_uncertainty'],
            'confidence_level' => $estimate['confidence_level'],
        ]);

        return $estimate;
    }

    protected function estimateDataUncertainty(array $executionResult): array
    {
        $score = 0.0;
        $factors = [];

        $dataQuality = $executionResult['data_quality'] ?? 'unknown';
        if ($dataQuality === 'low') {
            $score += 0.4;
            $factors[] = 'Low data quality detected';
        } elseif ($dataQuality === 'medium') {
            $score += 0.2;
            $factors[] = 'Moderate data quality issues';
        }

        $dataFreshness = $executionResult['data_freshness_hours'] ?? 0;
        if ($dataFreshness > 168) {
            $score += 0.3;
            $factors[] = 'Data is more than 7 days old';
        } elseif ($dataFreshness > 24) {
            $score += 0.15;
            $factors[] = 'Data is more than 1 day old';
        }

        $missingData = $executionResult['missing_data_fields'] ?? 0;
        if ($missingData > 0) {
            $score += min(0.3, $missingData * 0.05);
            $factors[] = "Missing {$missingData} data fields";
        }

        $sampleSize = $executionResult['sample_size'] ?? 1000;
        if ($sampleSize < 100) {
            $score += 0.25;
            $factors[] = 'Small sample size';
        } elseif ($sampleSize < 500) {
            $score += 0.1;
            $factors[] = 'Moderate sample size';
        }

        return [
            'type' => self::UNCERTAINTY_TYPE_DATA,
            'score' => min(1.0, $score),
            'factors' => $factors,
            'description' => 'Uncertainty due to data quality, freshness, or completeness issues',
        ];
    }

    protected function estimateModelUncertainty(array $executionResult): array
    {
        $score = 0.0;
        $factors = [];

        $modelComplexity = $executionResult['model_complexity'] ?? 'medium';
        if ($modelComplexity === 'very_high') {
            $score += 0.25;
            $factors[] = 'Very high model complexity';
        } elseif ($modelComplexity === 'high') {
            $score += 0.15;
            $factors[] = 'High model complexity';
        }

        $tokensUsed = $executionResult['tokens_used'] ?? 0;
        if ($tokensUsed > 8000) {
            $score += 0.2;
            $factors[] = 'Near or exceeding context window limit';
        } elseif ($tokensUsed > 6000) {
            $score += 0.1;
            $factors[] = 'High token usage';
        }

        $modelVersion = $executionResult['model_version'] ?? 'unknown';
        if ($modelVersion === 'unknown') {
            $score += 0.1;
            $factors[] = 'Unknown model version';
        }

        $temperature = $executionResult['temperature'] ?? 0.7;
        if ($temperature > 1.0) {
            $score += 0.15;
            $factors[] = 'High temperature increases randomness';
        }

        return [
            'type' => self::UNCERTAINTY_TYPE_MODEL,
            'score' => min(1.0, $score),
            'factors' => $factors,
            'description' => 'Uncertainty due to model limitations or constraints',
        ];
    }

    protected function estimateEpistemicUncertainty(array $executionResult, array $metaResult): array
    {
        $score = 0.0;
        $factors = [];

        $reflectionSuccess = $metaResult['reflection']['success'] ?? true;
        if (!$reflectionSuccess) {
            $score += 0.3;
            $factors[] = 'Self-reflection indicates potential issues';
        }

        $capabilityGap = $metaResult['capability_assessment']['knowledge_gaps'] ?? [];
        if (!empty($capabilityGap)) {
            $score += 0.25;
            $factors[] = 'Knowledge gaps identified';
        }

        $failureAnalysis = $metaResult['failure_analysis'] ?? null;
        if ($failureAnalysis) {
            $score += 0.2;
            $factors[] = 'Failure analysis required';
        }

        $isNovel = $executionResult['is_novel_situation'] ?? false;
        if ($isNovel) {
            $score += 0.3;
            $factors[] = 'Novel situation with no prior experience';
        }

        return [
            'type' => self::UNCERTAINTY_TYPE_EPISTEMIC,
            'score' => min(1.0, $score),
            'factors' => $factors,
            'description' => 'Uncertainty due to lack of knowledge or experience (reducible with more data)',
        ];
    }

    protected function estimateAleatoricUncertainty(array $executionResult): array
    {
        $score = 0.0;
        $factors = [];

        $domain = $executionResult['domain'] ?? 'unknown';
        if ($domain === 'market' || $domain === 'trading') {
            $score += 0.25;
            $factors[] = 'Inherent market volatility';
        }

        $userBehavior = $executionResult['involves_user_behavior'] ?? false;
        if ($userBehavior) {
            $score += 0.2;
            $factors[] = 'Unpredictable user behavior involved';
        }

        $externalFactors = $executionResult['external_factors'] ?? [];
        if (!empty($externalFactors)) {
            $score += 0.15;
            $factors[] = 'External factors beyond control';
        }

        $timeSensitivity = $executionResult['time_sensitive'] ?? false;
        if ($timeSensitivity) {
            $score += 0.1;
            $factors[] = 'Time-sensitive decision with incomplete information';
        }

        return [
            'type' => self::UNCERTAINTY_TYPE_ALEATORIC,
            'score' => min(1.0, $score),
            'factors' => $factors,
            'description' => 'Uncertainty due to inherent randomness in the domain (irreducible)',
        ];
    }

    protected function aggregateUncertainty(array $uncertaintyTypes): float
    {
        $weights = [
            self::UNCERTAINTY_TYPE_DATA => 0.3,
            self::UNCERTAINTY_TYPE_MODEL => 0.25,
            self::UNCERTAINTY_TYPE_EPISTEMIC => 0.3,
            self::UNCERTAINTY_TYPE_ALEATORIC => 0.15,
        ];

        $total = 0.0;
        foreach ($uncertaintyTypes as $type => $data) {
            $weight = $weights[$type] ?? 0.25;
            $total += $data['score'] * $weight;
        }

        return min(1.0, max(0.0, $total));
    }

    protected function uncertaintyToConfidence(float $uncertainty): string
    {
        if ($uncertainty < 0.15) {
            return self::CONFIDENCE_VERY_HIGH;
        } elseif ($uncertainty < 0.35) {
            return self::CONFIDENCE_HIGH;
        } elseif ($uncertainty < 0.55) {
            return self::CONFIDENCE_MEDIUM;
        } elseif ($uncertainty < 0.75) {
            return self::CONFIDENCE_LOW;
        }

        return self::CONFIDENCE_VERY_LOW;
    }

    protected function generateRecommendation(array $estimate): string
    {
        $uncertainty = $estimate['overall_uncertainty'];

        if ($uncertainty < 0.2) {
            return 'High confidence - proceed with execution';
        } elseif ($uncertainty < 0.4) {
            return 'Good confidence - proceed but monitor closely';
        } elseif ($uncertainty < 0.6) {
            return 'Moderate confidence - consider validation before proceeding';
        } elseif ($uncertainty < 0.8) {
            return 'Low confidence - seek human review or gather more data';
        }

        return 'Very low confidence - DO NOT proceed without human approval';
    }

    public function estimateTaskUncertainty(array $task): float
    {
        $complexity = $task['complexity'] ?? 'medium';
        $novelty = $task['novelty'] ?? 'low';
        $ambiguity = $task['ambiguity'] ?? 'low';

        $score = 0.2;

        if ($complexity === 'high') {
            $score += 0.2;
        } elseif ($complexity === 'very_high') {
            $score += 0.35;
        }

        if ($novelty === 'medium') {
            $score += 0.15;
        } elseif ($novelty === 'high') {
            $score += 0.3;
        }

        if ($ambiguity === 'medium') {
            $score += 0.1;
        } elseif ($ambiguity === 'high') {
            $score += 0.2;
        }

        return min(1.0, max(0.0, $score));
    }

    protected function recordEstimate(array $estimate): void
    {
        $this->uncertaintyHistory[] = $estimate;

        if (count($this->uncertaintyHistory) > 1000) {
            array_shift($this->uncertaintyHistory);
        }

        $this->updatedAt = Carbon::now();
    }

    protected function updateCalibration(array $estimate): void
    {
        $this->confidenceCalibration['calibration_samples']++;
        $this->confidenceCalibration['last_calibration'] = Carbon::now()->toDateTimeString();
        $this->saveToCache();
    }

    public function getRecentEstimates(int $limit = 10): array
    {
        return array_slice(array_reverse($this->uncertaintyHistory), 0, $limit);
    }

    protected function saveToCache(): void
    {
        Cache::put('uncertainty_estimator:data', [
            'uncertainty_history' => $this->uncertaintyHistory,
            'confidence_calibration' => $this->confidenceCalibration,
        ], 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $data = Cache::get('uncertainty_estimator:data', []);
        $this->uncertaintyHistory = $data['uncertainty_history'] ?? [];
        $this->confidenceCalibration = $data['confidence_calibration'] ?? $this->confidenceCalibration;
    }

    public function toArray(): array
    {
        return [
            'estimator_id' => $this->estimatorId,
            'estimates_count' => count($this->uncertaintyHistory),
            'calibration' => $this->confidenceCalibration,
            'recent_estimates' => $this->getRecentEstimates(5),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
