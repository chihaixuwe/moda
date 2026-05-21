<?php

namespace App\AI\Graph;

use Illuminate\Support\Facades\Log;

class GraphRecommendationEngine
{
    protected Neo4jManager $neo4j;
    protected EntityRelationMapper $mapper;

    public function __construct(Neo4jManager $neo4j, EntityRelationMapper $mapper)
    {
        $this->neo4j = $neo4j;
        $this->mapper = $mapper;
    }

    public function recommendForUser(string $userId, int $limit = 10): array
    {
        $cypher = <<<CYPHER
MATCH (u:User {id: \\$userId})-[:LIKES|VIEWED|BOUGHT|MODIFIED]->(x)<-[:LIKES|BOUGHT|SIMILAR_TO]-(other)
WITH x, collect(other) AS similarSources
MATCH (similarSources)-[r:LIKES|BOUGHT|SIMILAR_TO]->(recommendation:Product)
RETURN recommendation, count(r) AS score
ORDER BY score DESC
LIMIT \\$limit
CYPHER;

        $params = ['userId' => $userId, 'limit' => $limit];

        Log::info('[GraphRecommendationEngine] Recommend for user', ['user' => $userId]);

        return $this->neo4j->runQuery($cypher, $params);
    }

    public function recommendStylesForUser(string $userId, int $limit = 10): array
    {
        $cypher = <<<CYPHER
MATCH (u:User {id: \\$userId})-[:LIKES|VIEWED|BOUGHT|MODIFIED]->(s:Style)
MATCH (s)-[:SIMILAR_TO|INSPIRED_BY|TRENDING_IN]->(related)
RETURN related, count(*) AS score
ORDER BY score DESC
LIMIT \\$limit
CYPHER;

        return $this->neo4j->runQuery($cypher, ['userId' => $userId, 'limit' => $limit]);
    }
}
