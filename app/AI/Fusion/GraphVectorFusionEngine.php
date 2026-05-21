<?php

namespace App\AI\Fusion;

use App\AI\Graph\GraphSearchEngine;
use App\AI\Memory\SemanticMemory;
use App\AI\Memory\LongTermMemory;

class GraphVectorFusionEngine
{
    protected GraphSearchEngine $graphSearch;
    protected SemanticMemory $semanticMemory;
    protected LongTermMemory $longTermMemory;
    protected HybridSearchEngine $hybridSearch;
    protected SemanticRelationEngine $relationEngine;

    public function __construct(
        GraphSearchEngine $graphSearch,
        SemanticMemory $semanticMemory,
        LongTermMemory $longTermMemory,
        HybridSearchEngine $hybridSearch,
        SemanticRelationEngine $relationEngine
    ) {
        $this->graphSearch = $graphSearch;
        $this->semanticMemory = $semanticMemory;
        $this->longTermMemory = $longTermMemory;
        $this->hybridSearch = $hybridSearch;
        $this->relationEngine = $relationEngine;
    }

    public function fuse(string $query, array $options = []): array
    {
        $userId = $options['user_id'] ?? null;
        $limit = $options['limit'] ?? 20;
        $useGraph = $options['use_graph'] ?? true;
        $useVector = $options['use_vector'] ?? true;

        $graphResults = $useGraph ? $this->getGraphResults($query, $userId, $limit) : [];
        $vectorResults = $useVector ? $this->getVectorResults($query, $limit) : [];

        $merged = $this->mergeGraphAndVector($graphResults, $vectorResults);
        $scored = $this->scoreAndRank($merged, $query, $userId);
        $relations = $this->inferRelations($scored, $userId);

        return [
            'success' => true,
            'query' => $query,
            'graph_count' => count($graphResults),
            'vector_count' => count($vectorResults),
            'merged_count' => count($scored),
            'results' => array_slice($scored, 0, $limit),
            'relations' => $relations,
        ];
    }

    protected function getGraphResults(string $query, ?string $userId, int $limit): array
    {
        if ($userId) {
            $userPreferences = $this->longTermMemory->getUserPreferences($userId);
            if ($userPreferences['success'] && !empty($userPreferences['data'])) {
                return $userPreferences['data'];
            }
        }

        $graphSearchResult = $this->graphSearch->findRelated('design', $query, $limit);
        return $graphSearchResult['result']['results'][0]['data'] ?? [];
    }

    protected function getVectorResults(string $query, int $limit): array
    {
        $vectorResult = $this->semanticMemory->searchByText($query, $limit);
        return $vectorResult['results'] ?? [];
    }

    public function mergeGraphAndVector(array $graphResults, array $vectorResults): array
    {
        $merged = [];

        foreach ($graphResults as $item) {
            $node = $item['row'][0]['n'] ?? $item['item'] ?? $item;
            $id = $node['properties']['id'] ?? $node['id'] ?? uniqid('graph_');
            $merged[$id] = [
                'id' => $id,
                'source' => 'graph',
                'item' => $node,
                'graph_score' => 1.0,
            ];
        }

        foreach ($vectorResults as $item) {
            $id = $item['id'] ?? uniqid('vector_');
            if (isset($merged[$id])) {
                $merged[$id]['source'] = 'hybrid';
                $merged[$id]['vector_score'] = $item['score'] ?? 0.5;
            } else {
                $merged[$id] = [
                    'id' => $id,
                    'source' => 'vector',
                    'item' => $item,
                    'vector_score' => $item['score'] ?? 0.5,
                ];
            }
        }

        return array_values($merged);
    }

    protected function scoreAndRank(array $merged, string $query, ?string $userId): array
    {
        $scored = [];

        foreach ($merged as $item) {
            $graphScore = $item['graph_score'] ?? 0.0;
            $vectorScore = $item['vector_score'] ?? 0.0;

            $totalScore = $this->calculateFusionScore($graphScore, $vectorScore, $item);

            $scored[] = array_merge($item, [
                'total_score' => $totalScore,
                'graph_score' => $graphScore,
                'vector_score' => $vectorScore,
            ]);
        }

        usort($scored, function ($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });

        return $scored;
    }

    protected function calculateFusionScore(float $graphScore, float $vectorScore, array $item): float
    {
        $graphWeight = 0.6;
        $vectorWeight = 0.4;

        if ($item['source'] === 'graph') {
            $graphWeight = 0.8;
            $vectorWeight = 0.2;
        } elseif ($item['source'] === 'vector') {
            $graphWeight = 0.3;
            $vectorWeight = 0.7;
        }

        return ($graphScore * $graphWeight) + ($vectorScore * $vectorWeight);
    }

    protected function inferRelations(array $scored, ?string $userId): array
    {
        if (empty($scored) || $userId === null) {
            return [];
        }

        $sampleItem = $scored[0]['item'] ?? null;
        if ($sampleItem === null) {
            return [];
        }

        return $this->relationEngine->inferRelation(['item' => $sampleItem], ['user_id' => $userId]);
    }

    public function recommendForUser(string $userId, string $context = '', int $limit = 10): array
    {
        $userPrefs = $this->longTermMemory->getUserPreferences($userId);
        $styleRelations = $this->longTermMemory->getStyleRelations($userId);

        $query = $context ?: 'fashion design';
        return $this->fuse($query, [
            'user_id' => $userId,
            'limit' => $limit,
        ]);
    }
}

