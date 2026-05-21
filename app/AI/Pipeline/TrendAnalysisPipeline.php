<?php

namespace App\AI\Pipeline;

use App\AI\Events\FashionEvent;
use App\AI\Events\BehaviorEvent;
use App\AI\Events\PurchaseEvent;
use App\AI\Events\SearchEvent;
use App\AI\Events\TrendCaptureEvent;
use Illuminate\Support\Facades\Log;

class TrendAnalysisPipeline
{
    public function process(FashionEvent $event): array
    {
        $pipelineId = uniqid('trend_analysis_', true);

        Log::info('[TrendAnalysisPipeline] Analyzing trends for event', [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
        ]);

        $result = [
            'pipeline_id' => $pipelineId,
            'success' => true,
            'trends_detected' => [],
            'signals' => [],
            'alerts' => [],
        ];

        try {
            $analysisResult = $this->analyze($event);
            $result = array_merge($result, $analysisResult);
        } catch (\Exception $e) {
            Log::error('[TrendAnalysisPipeline] Trend analysis failed', [
                'pipeline_id' => $pipelineId,
                'error' => $e->getMessage(),
            ]);

            $result['success'] = false;
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    protected function analyze(FashionEvent $event): array
    {
        $trendsDetected = [];
        $signals = [];
        $alerts = [];

        switch ($event->eventType) {
            case FashionEvent::EVENT_TYPE_BEHAVIOR:
                $analysis = $this->analyzeBehavior($event);
                $trendsDetected = $analysis['trends'];
                $signals = $analysis['signals'];
                break;

            case FashionEvent::EVENT_TYPE_PURCHASE:
                $analysis = $this->analyzePurchase($event);
                $trendsDetected = $analysis['trends'];
                $signals = $analysis['signals'];
                break;

            case FashionEvent::EVENT_TYPE_SEARCH:
                $analysis = $this->analyzeSearch($event);
                $trendsDetected = $analysis['trends'];
                $signals = $analysis['signals'];
                break;

            case FashionEvent::EVENT_TYPE_TREND_CAPTURE:
                $analysis = $this->analyzeTrendCapture($event);
                $trendsDetected = $analysis['trends'];
                $alerts = $analysis['alerts'];
                break;
        }

        Log::info('[TrendAnalysisPipeline] Trend analysis complete', [
            'trends_detected_count' => count($trendsDetected),
            'signals_count' => count($signals),
            'alerts_count' => count($alerts),
        ]);

        return [
            'trends_detected' => $trendsDetected,
            'signals' => $signals,
            'alerts' => $alerts,
        ];
    }

    protected function analyzeBehavior(BehaviorEvent $event): array
    {
        $trends = [];
        $signals = [];

        $action = $event->getAction();
        $productId = $event->getProductId();
        $weight = $event->getWeight();

        if ($weight >= 5) {
            $signals[] = [
                'type' => 'high_engagement',
                'product_id' => $productId,
                'action' => $action,
                'weight' => $weight,
            ];
        }

        if ($action === BehaviorEvent::BEHAVIOR_SAVE) {
            $trends[] = [
                'type' => 'user_preference',
                'product_id' => $productId,
                'strength' => 'medium',
            ];
        }

        if ($action === BehaviorEvent::BEHAVIOR_ADD_TO_CART) {
            $trends[] = [
                'type' => 'purchase_intent',
                'product_id' => $productId,
                'strength' => 'high',
            ];
        }

        return [
            'trends' => $trends,
            'signals' => $signals,
        ];
    }

    protected function analyzePurchase(PurchaseEvent $event): array
    {
        $trends = [];
        $signals = [];

        $productIds = $event->getProductIds();
        $isRepeat = $event->isRepeatPurchase();

        foreach ($productIds as $productId) {
            $trends[] = [
                'type' => 'sales_trend',
                'product_id' => $productId,
                'direction' => 'up',
            ];
        }

        if ($isRepeat) {
            $signals[] = [
                'type' => 'customer_loyalty',
                'user_id' => $event->userId,
                'strength' => 'high',
            ];
        }

        return [
            'trends' => $trends,
            'signals' => $signals,
        ];
    }

    protected function analyzeSearch(SearchEvent $event): array
    {
        $trends = [];
        $signals = [];

        $query = $event->getQuery();
        $clickedProductId = $event->getClickedProductId();

        if ($query) {
            $trends[] = [
                'type' => 'search_trend',
                'query' => $query,
                'timestamp' => now()->toDateTimeString(),
            ];
        }

        if ($clickedProductId) {
            $signals[] = [
                'type' => 'relevance_signal',
                'query' => $query,
                'product_id' => $clickedProductId,
            ];
        }

        return [
            'trends' => $trends,
            'signals' => $signals,
        ];
    }

    protected function analyzeTrendCapture(TrendCaptureEvent $event): array
    {
        $trends = [];
        $alerts = [];

        $trendName = $event->getTrendName();
        $momentum = $event->getMomentum();
        $confidence = $event->getConfidence();

        $trends[] = [
            'type' => 'external_trend',
            'name' => $trendName,
            'momentum' => $momentum,
            'confidence' => $confidence,
            'source' => $event->getTrendSource(),
        ];

        if ($momentum === TrendCaptureEvent::TREND_MOMENTUM_PEAK && $confidence >= 0.8) {
            $alerts[] = [
                'type' => 'trend_peak_alert',
                'trend_name' => $trendName,
                'priority' => 'high',
            ];
        }

        if ($momentum === TrendCaptureEvent::TREND_MOMENTUM_EMERGING && $confidence >= 0.6) {
            $alerts[] = [
                'type' => 'emerging_trend_alert',
                'trend_name' => $trendName,
                'priority' => 'medium',
            ];
        }

        return [
            'trends' => $trends,
            'alerts' => $alerts,
        ];
    }
}
