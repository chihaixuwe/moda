<?php

namespace App\AI\Pipeline;

use App\AI\Events\FashionEvent;
use Illuminate\Support\Facades\Log;

class VectorizationPipeline
{
    public function process(FashionEvent $event): array
    {
        $pipelineId = uniqid('vectorization_', true);

        Log::info('[VectorizationPipeline] Vectorizing event', [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
        ]);

        $result = [
            'pipeline_id' => $pipelineId,
            'success' => true,
            'vectors_updated' => [],
            'embeddings_generated' => 0,
            'embeddings_updated' => 0,
        ];

        try {
            $vectorResult = $this->vectorize($event);
            $result = array_merge($result, $vectorResult);
        } catch (\Exception $e) {
            Log::error('[VectorizationPipeline] Vectorization failed', [
                'pipeline_id' => $pipelineId,
                'error' => $e->getMessage(),
            ]);

            $result['success'] = false;
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    protected function vectorize(FashionEvent $event): array
    {
        $vectorsUpdated = [];
        $embeddingsGenerated = 0;
        $embeddingsUpdated = 0;

        $payload = $event->payload;

        if (isset($payload['product_id'])) {
            $productId = $payload['product_id'];
            $vectorsUpdated[] = [
                'type' => 'product',
                'id' => $productId,
            ];
            $embeddingsGenerated++;
        }

        if (isset($payload['product_data'])) {
            $vectorsUpdated[] = [
                'type' => 'product_data',
                'id' => $payload['product_id'] ?? null,
            ];
            $embeddingsUpdated++;
        }

        if (isset($payload['query'])) {
            $vectorsUpdated[] = [
                'type' => 'query',
                'query' => $payload['query'],
            ];
            $embeddingsGenerated++;
        }

        if (isset($payload['message'])) {
            $vectorsUpdated[] = [
                'type' => 'message',
                'message' => $payload['message'],
            ];
            $embeddingsGenerated++;
        }

        if (isset($payload['trend_name'])) {
            $vectorsUpdated[] = [
                'type' => 'trend',
                'name' => $payload['trend_name'],
            ];
            $embeddingsGenerated++;
        }

        Log::info('[VectorizationPipeline] Vectorization complete', [
            'vectors_updated_count' => count($vectorsUpdated),
            'embeddings_generated' => $embeddingsGenerated,
            'embeddings_updated' => $embeddingsUpdated,
        ]);

        return [
            'vectors_updated' => $vectorsUpdated,
            'embeddings_generated' => $embeddingsGenerated,
            'embeddings_updated' => $embeddingsUpdated,
        ];
    }
}
