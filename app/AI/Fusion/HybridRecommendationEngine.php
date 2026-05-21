<?php

namespace App\AI\Fusion;

use App\AI\Fusion\GraphVectorFusionEngine;
use Illuminate\Support\Facades\Log;

class HybridRecommendationEngine
{
    protected GraphVectorFusionEngine $fusionEngine;
    protected SemanticRelationFusion $relationFusion;

    public function __construct(GraphVectorFusionEngine $fusionEngine, SemanticRelationFusion $relationFusion)
    {
        $this->fusionEngine = $fusionEngine;
        $this->relationFusion = $relationFusion;
    }

    public function recommend(string $userId, string $context = '', int $limit = 10): array
    {
        Log::info('[HybridRecommendationEngine] Generating hybrid recommendations', [
            'user_id' => $userId,
            'context' => $context,
            'limit' => $limit,
        ]);

        $query = $context ?: 'fashion inspiration';

        if (method_exists($this->fusionEngine, 'recommendForUser')) {
            return $this->fusionEngine->recommendForUser($userId, $query, $limit);
        }

        $fusion = $this->fusionEngine->fuse($query, ['user_id' => $userId, 'limit' => $limit]);
        $relations = $this->relationFusion->inferRelations($fusion['results'] ?? [], ['user_id' => $userId]);

        return [
            'success' => true,
            'user_id' => $userId,
            'query' => $query,
            'recommendations' => array_slice($fusion['results'] ?? [], 0, $limit),
            'relations' => $relations,
            'source' => 'hybrid_fusion',
        ];
    }
}
