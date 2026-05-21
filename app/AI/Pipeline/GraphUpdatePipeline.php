<?php

namespace App\AI\Pipeline;

use App\AI\Events\FashionEvent;
use App\AI\Events\BehaviorEvent;
use App\AI\Events\PurchaseEvent;
use App\AI\Events\TryOnEvent;
use App\AI\Events\SearchEvent;
use App\AI\Events\ConversationEvent;
use App\AI\Events\TrendCaptureEvent;
use Illuminate\Support\Facades\Log;

class GraphUpdatePipeline
{
    public function process(FashionEvent $event): array
    {
        $pipelineId = uniqid('graph_update_', true);

        Log::info('[GraphUpdatePipeline] Updating graph for event', [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
        ]);

        $result = [
            'pipeline_id' => $pipelineId,
            'success' => true,
            'updates' => [],
            'nodes_created' => 0,
            'edges_created' => 0,
            'nodes_updated' => 0,
            'edges_updated' => 0,
        ];

        try {
            $updateResult = $this->updateGraph($event);
            $result = array_merge($result, $updateResult);
        } catch (\Exception $e) {
            Log::error('[GraphUpdatePipeline] Graph update failed', [
                'pipeline_id' => $pipelineId,
                'error' => $e->getMessage(),
            ]);

            $result['success'] = false;
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    protected function updateGraph(FashionEvent $event): array
    {
        $updates = [];

        switch ($event->eventType) {
            case FashionEvent::EVENT_TYPE_BEHAVIOR:
                $updates = $this->updateBehaviorGraph($event);
                break;

            case FashionEvent::EVENT_TYPE_PURCHASE:
                $updates = $this->updatePurchaseGraph($event);
                break;

            case FashionEvent::EVENT_TYPE_TRY_ON:
                $updates = $this->updateTryOnGraph($event);
                break;

            case FashionEvent::EVENT_TYPE_SEARCH:
                $updates = $this->updateSearchGraph($event);
                break;

            case FashionEvent::EVENT_TYPE_CONVERSATION:
                $updates = $this->updateConversationGraph($event);
                break;

            case FashionEvent::EVENT_TYPE_TREND_CAPTURE:
                $updates = $this->updateTrendGraph($event);
                break;
        }

        return $updates;
    }

    protected function updateBehaviorGraph(BehaviorEvent $event): array
    {
        $userId = $event->userId;
        $productId = $event->getProductId();
        $action = $event->getAction();
        $weight = $event->getWeight();

        Log::info('[GraphUpdatePipeline] Updating behavior graph', [
            'user_id' => $userId,
            'product_id' => $productId,
            'action' => $action,
            'weight' => $weight,
        ]);

        return [
            'updates' => [
                'type' => 'behavior',
                'user_id' => $userId,
                'product_id' => $productId,
                'action' => $action,
                'weight' => $weight,
            ],
            'nodes_created' => 0,
            'edges_created' => 1,
            'nodes_updated' => 1,
            'edges_updated' => 1,
        ];
    }

    protected function updatePurchaseGraph(PurchaseEvent $event): array
    {
        $userId = $event->userId;
        $productIds = $event->getProductIds();
        $weight = $event->getWeight();

        Log::info('[GraphUpdatePipeline] Updating purchase graph', [
            'user_id' => $userId,
            'product_ids' => $productIds,
            'weight' => $weight,
        ]);

        return [
            'updates' => [
                'type' => 'purchase',
                'user_id' => $userId,
                'product_ids' => $productIds,
                'weight' => $weight,
                'is_repeat' => $event->isRepeatPurchase(),
            ],
            'nodes_created' => 0,
            'edges_created' => count($productIds),
            'nodes_updated' => 1,
            'edges_updated' => count($productIds),
        ];
    }

    protected function updateTryOnGraph(TryOnEvent $event): array
    {
        $userId = $event->userId;
        $productId = $event->getProductId();
        $size = $event->getSize();
        $fitRating = $event->getFitRating();

        Log::info('[GraphUpdatePipeline] Updating try-on graph', [
            'user_id' => $userId,
            'product_id' => $productId,
            'size' => $size,
            'fit_rating' => $fitRating,
        ]);

        return [
            'updates' => [
                'type' => 'try_on',
                'user_id' => $userId,
                'product_id' => $productId,
                'size' => $size,
                'fit_rating' => $fitRating,
            ],
            'nodes_created' => 0,
            'edges_created' => 1,
            'nodes_updated' => 1,
            'edges_updated' => 1,
        ];
    }

    protected function updateSearchGraph(SearchEvent $event): array
    {
        $userId = $event->userId;
        $query = $event->getQuery();
        $clickedProductId = $event->getClickedProductId();

        Log::info('[GraphUpdatePipeline] Updating search graph', [
            'user_id' => $userId,
            'query' => $query,
            'clicked_product_id' => $clickedProductId,
        ]);

        return [
            'updates' => [
                'type' => 'search',
                'user_id' => $userId,
                'query' => $query,
                'clicked_product_id' => $clickedProductId,
            ],
            'nodes_created' => 1,
            'edges_created' => $clickedProductId ? 1 : 0,
            'nodes_updated' => 1,
            'edges_updated' => 0,
        ];
    }

    protected function updateConversationGraph(ConversationEvent $event): array
    {
        $userId = $event->userId;
        $intent = $event->getIntent();
        $recommendedProductIds = $event->getRecommendedProductIds();

        Log::info('[GraphUpdatePipeline] Updating conversation graph', [
            'user_id' => $userId,
            'intent' => $intent,
            'recommended_product_ids' => $recommendedProductIds,
        ]);

        return [
            'updates' => [
                'type' => 'conversation',
                'user_id' => $userId,
                'intent' => $intent,
                'recommended_product_ids' => $recommendedProductIds,
            ],
            'nodes_created' => 1,
            'edges_created' => count($recommendedProductIds),
            'nodes_updated' => 1,
            'edges_updated' => 0,
        ];
    }

    protected function updateTrendGraph(TrendCaptureEvent $event): array
    {
        $trendName = $event->getTrendName();
        $category = $event->getTrendCategory();
        $source = $event->getTrendSource();
        $relatedProductIds = $event->getRelatedProductIds();

        Log::info('[GraphUpdatePipeline] Updating trend graph', [
            'trend_name' => $trendName,
            'category' => $category,
            'source' => $source,
            'related_product_ids' => $relatedProductIds,
        ]);

        return [
            'updates' => [
                'type' => 'trend',
                'trend_name' => $trendName,
                'category' => $category,
                'source' => $source,
                'related_product_ids' => $relatedProductIds,
            ],
            'nodes_created' => 1,
            'edges_created' => count($relatedProductIds),
            'nodes_updated' => 0,
            'edges_updated' => 0,
        ];
    }
}
