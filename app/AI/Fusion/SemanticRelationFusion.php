<?php

namespace App\AI\Fusion;

use App\AI\Fusion\SemanticRelationEngine;

class SemanticRelationFusion
{
    protected SemanticRelationEngine $relationEngine;

    public function __construct(?SemanticRelationEngine $relationEngine = null)
    {
        $this->relationEngine = $relationEngine ?? new SemanticRelationEngine();
    }

    public function inferRelations(array $itemSet, array $context = []): array
    {
        if (method_exists($this->relationEngine, 'inferRelation')) {
            return $this->relationEngine->inferRelation($itemSet, $context);
        }

        return [
            'success' => false,
            'message' => 'Semantic relation inference is not available',
        ];
    }
}
