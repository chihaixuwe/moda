<?php

namespace App\AI\Graph;

use Illuminate\Support\Facades\Log;

class KnowledgeGraphEngine
{
    protected Neo4jManager $neo4j;
    protected EntityRelationMapper $mapper;

    public function __construct(Neo4jManager $neo4j, EntityRelationMapper $mapper)
    {
        $this->neo4j = $neo4j;
        $this->mapper = $mapper;
    }

    public function createEntity(string $type, string $id, array $properties = []): array
    {
        $label = $this->mapper->getNodeLabel($type);
        $payload = $this->mapper->buildNodePayload($type, $id, $properties);

        $cypher = "MERGE (n:{$label} {id: \\$id}) SET n += \\$props RETURN n";
        $params = ['id' => $id, 'props' => $properties];

        Log::info('[KnowledgeGraphEngine] Creating entity', ['type' => $type, 'id' => $id]);

        return $this->neo4j->runQuery($cypher, $params);
    }

    public function relateEntities(string $fromType, string $fromId, string $relationKey, string $toType, string $toId, array $properties = []): array
    {
        $fromLabel = $this->mapper->getNodeLabel($fromType);
        $toLabel = $this->mapper->getNodeLabel($toType);
        $relationType = $this->mapper->getRelationshipType($relationKey);
        $payload = $this->mapper->buildRelationshipPayload($relationKey, $properties);

        $cypher = <<<CYPHER
MERGE (from:{$fromLabel} {id: \\$fromId})
MERGE (to:{$toLabel} {id: \\$toId})
MERGE (from)-[r:{$relationType}]->(to)
SET r += \\$props
RETURN from, r, to
CYPHER;

        $params = ['fromId' => $fromId, 'toId' => $toId, 'props' => $payload];

        Log::info('[KnowledgeGraphEngine] Relating entities', ['from' => $fromId, 'to' => $toId, 'relation' => $relationType]);

        return $this->neo4j->runQuery($cypher, $params);
    }

    public function fetchNeighbors(string $type, string $id, int $depth = 1): array
    {
        $label = $this->mapper->getNodeLabel($type);
        $cypher = "MATCH (n:{$label} {id: \\$id})-[*1..{$depth}]-(neighbor) RETURN neighbor, relationships((n)-[*1..{$depth}]-(neighbor)) AS relations LIMIT 200";

        return $this->neo4j->runQuery($cypher, ['id' => $id]);
    }

    public function searchByLabel(string $type, array $properties = []): array
    {
        $label = $this->mapper->getNodeLabel($type);
        $filters = [];
        $params = [];

        foreach ($properties as $key => $value) {
            $filters[] = 'n.' . $key . ' = $' . $key;
            $params[$key] = $value;
        }

        $where = empty($filters) ? '' : 'WHERE ' . implode(' AND ', $filters);
        $cypher = "MATCH (n:{$label}) {$where} RETURN n LIMIT 200";

        return $this->neo4j->runQuery($cypher, $params);
    }

    public function Query(string $cypher, array $params = []): array
    {
        Log::info('[KnowledgeGraphEngine] Executing query', ['cypher' => substr($cypher, 0, 200)]);

        $result = $this->neo4j->runQuery($cypher, $params);

        $nodes = [];
        $edges = [];

        foreach ($result['records'] ?? [] as $record) {
            foreach ($record as $key => $value) {
                if (is_object($value) && isset($value->labels)) {
                    $nodeId = $value->id ?? $value->properties['id'] ?? uniqid('node_');
                    $nodes[$nodeId] = [
                        'id' => $nodeId,
                        'labels' => $value->labels,
                        'properties' => $value->properties ?? [],
                    ];
                } elseif (is_object($value) && isset($value->type)) {
                    $edgeId = $value->id ?? uniqid('edge_');
                    $edges[$edgeId] = [
                        'id' => $edgeId,
                        'type' => $value->type,
                        'startNodeId' => $value->startNodeId ?? null,
                        'endNodeId' => $value->endNodeId ?? null,
                        'properties' => $value->properties ?? [],
                    ];
                }
            }
        }

        return [
            'success' => true,
            'query' => $cypher,
            'params' => $params,
            'nodes' => array_values($nodes),
            'edges' => array_values($edges),
            'nodeCount' => count($nodes),
            'edgeCount' => count($edges),
            'rawResult' => $result,
        ];
    }
}
