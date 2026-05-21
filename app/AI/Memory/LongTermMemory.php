<?php

namespace App\AI\Memory;

use App\AI\Graph\GraphMemoryEngine;
use App\AI\Graph\KnowledgeGraphEngine;
use App\AI\Graph\Neo4jManager;

class LongTermMemory
{
    protected GraphMemoryEngine $graphMemory;
    protected KnowledgeGraphEngine $knowledgeGraph;

    public function __construct(GraphMemoryEngine $graphMemory, KnowledgeGraphEngine $knowledgeGraph)
    {
        $this->graphMemory = $graphMemory;
        $this->knowledgeGraph = $knowledgeGraph;
    }

    public function storeUserPreference(string $userId, string $preferenceType, array $data): array
    {
        return $this->graphMemory->ingestEvent($userId, 'preference', [
            'preference_type' => $preferenceType,
            ...$data,
        ]);
    }

    public function storeBrandRelationship(string $brandId, string $brandName, array $attributes = []): array
    {
        $this->knowledgeGraph->createEntity('brand', $brandId, [
            'name' => $brandName,
            ...$attributes,
        ]);

        return ['success' => true, 'brand_id' => $brandId];
    }

    public function storeAgentRelationship(string $agentId, string $agentType, array $capabilities = []): array
    {
        $this->knowledgeGraph->createEntity('agent', $agentId, [
            'type' => $agentType,
            'capabilities' => $capabilities,
        ]);

        return ['success' => true, 'agent_id' => $agentId];
    }

    public function storeWorkflowRelationship(string $workflowId, string $workflowName, array $steps = []): array
    {
        $this->knowledgeGraph->createEntity('workflow', $workflowId, [
            'name' => $workflowName,
            'steps' => $steps,
        ]);

        return ['success' => true, 'workflow_id' => $workflowId];
    }

    public function relateUserToBrand(string $userId, string $brandId, string $relationType = 'prefers', array $metadata = []): array
    {
        $this->knowledgeGraph->relateEntities('user', $userId, $relationType, 'brand', $brandId, [
            ...$metadata,
            'created_at' => now()->toDateTimeString(),
        ]);

        return ['success' => true, 'relation' => $relationType];
    }

    public function relateUserToStyle(string $userId, string $styleId, array $styleAttributes = []): array
    {
        $this->knowledgeGraph->createEntity('style', $styleId, $styleAttributes);
        $this->knowledgeGraph->relateEntities('user', $userId, 'likes', 'style', $styleId, [
            'created_at' => now()->toDateTimeString(),
        ]);

        return ['success' => true, 'style_id' => $styleId];
    }

    public function getUserPreferences(string $userId): array
    {
        $query = 'MATCH (u:user {id: $userId})-[r]->(related) RETURN type(r) as relation, related';
        $result = $this->knowledgeGraph->query($query, ['userId' => $userId]);

        return $this->formatQueryResult($result);
    }

    public function getBrandNetwork(string $brandId): array
    {
        $query = 'MATCH (b:brand {id: $brandId})-[r]-(related) RETURN type(r) as relation, related';
        $result = $this->knowledgeGraph->query($query, ['brandId' => $brandId]);

        return $this->formatQueryResult($result);
    }

    public function getStyleRelations(string $styleId): array
    {
        $query = 'MATCH (s:style {id: $styleId})-[r]-(related) RETURN type(r) as relation, related';
        $result = $this->knowledgeGraph->query($query, ['styleId' => $styleId]);

        return $this->formatQueryResult($result);
    }

    public function queryRelationships(string $fromType, string $fromId, string $relationType = null): array
    {
        if ($relationType) {
            $query = 'MATCH (a:' . $fromType . ' {id: $fromId})-[r:' . $relationType . ']->(b) RETURN r, b';
        } else {
            $query = 'MATCH (a:' . $fromType . ' {id: $fromId})-[r]->(b) RETURN type(r) as relation, b';
        }

        $result = $this->knowledgeGraph->query($query, ['fromId' => $fromId]);
        return $this->formatQueryResult($result);
    }

    protected function formatQueryResult(array $result): array
    {
        if (!$result['success']) {
            return ['success' => false, 'error' => $result['message'] ?? 'Query failed'];
        }

        $records = $result['result']['results'][0]['data'] ?? [];
        $formatted = [];

        foreach ($records as $record) {
            $formatted[] = [
                'relation' => $record['row'][0] ?? 'unknown',
                'node' => $record['row'][1] ?? null,
            ];
        }

        return ['success' => true, 'data' => $formatted];
    }
}
