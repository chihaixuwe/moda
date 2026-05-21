<?php

namespace App\AI\Graph;

use Illuminate\Support\Facades\Log;

class TrendRelationshipEngine
{
    protected Neo4jManager $neo4j;

    public function __construct(Neo4jManager $neo4j)
    {
        $this->neo4j = $neo4j;
    }

    public function findTrending(string $label = 'Trend', int $limit = 10): array
    {
        $cypher = <<<CYPHER
MATCH (t:{$label})<-[r:TRENDING_IN]-(source)
RETURN t, count(r) AS momentum
ORDER BY momentum DESC
LIMIT \\$limit
CYPHER;

        Log::info('[TrendRelationshipEngine] Fetching trending nodes', ['label' => $label]);

        return $this->neo4j->runQuery($cypher, ['limit' => $limit]);
    }

    public function findTrendingSuppliers(int $limit = 10): array
    {
        $cypher = <<<CYPHER
MATCH (s:Supplier)-[r:SUPPLIED_BY]->(p:Product)
RETURN s, count(r) AS momentum
ORDER BY momentum DESC
LIMIT \\$limit
CYPHER;

        return $this->neo4j->runQuery($cypher, ['limit' => $limit]);
    }
}
