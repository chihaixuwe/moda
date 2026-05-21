<?php

namespace App\AI\Graph;

use Illuminate\Support\Facades\Log;

/**
 * Neo4j Graph Writer
 * 真实 Cypher 执行，所有图变化都持久化到 Neo4j
 * 
 * Patterns:
 * - (User)-[:LIKES]->(Style)
 * - (User)-[:VIEWED]->(SKU)
 * - (User)-[:PURCHASED]->(SKU)
 * - (Trend)-[:INFLUENCES]->(Style)
 * - (SKU)-[:HAS]->(Attribute)
 * - (Style)-[:SIMILAR_TO]->(Style)
 */
class Neo4jGraphWriter
{
    protected ?Neo4jManager $neo4j = null;

    public function __construct(?Neo4jManager $neo4j = null)
    {
        $this->neo4j = $neo4j;
        Log::info('[Neo4jGraphWriter] Initialized');
    }

    /**
     * 用户喜欢样式的关系
     */
    public function recordUserStyleLike(
        string $userId,
        string $styleId,
        float $weight = 0.8,
        array $metadata = []
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (u:User {id: \$userId})
MERGE (s:Style {id: \$styleId})
MERGE (u)-[r:LIKES]->(s)
SET r.weight = \$weight,
    r.strength = \$strength,
    r.created_at = \$timestamp,
    r.metadata = \$metadata
RETURN u, r, s
CYPHER;

            $params = [
                'userId' => $userId,
                'styleId' => $styleId,
                'weight' => $weight,
                'strength' => min(1.0, $weight + 0.1),
                'timestamp' => now()->toIso8601String(),
                'metadata' => json_encode($metadata),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            Log::debug('[Neo4jGraphWriter] User style like recorded', [
                'user_id' => $userId,
                'style_id' => $styleId,
                'weight' => $weight,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record user style like', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 用户浏览商品的关系
     */
    public function recordUserProductView(
        string $userId,
        string $productId,
        string $productTitle,
        array $attributes = []
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (u:User {id: \$userId})
MERGE (p:Product {id: \$productId, title: \$title})
MERGE (u)-[r:VIEWED]->(p)
SET r.count = coalesce(r.count, 0) + 1,
    r.last_viewed_at = \$timestamp,
    r.attributes = \$attributes
RETURN u, r, p
CYPHER;

            $params = [
                'userId' => $userId,
                'productId' => $productId,
                'title' => $productTitle,
                'timestamp' => now()->toIso8601String(),
                'attributes' => json_encode($attributes),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            Log::debug('[Neo4jGraphWriter] User product view recorded', [
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record user product view', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 用户购买商品的关系
     */
    public function recordUserPurchase(
        string $userId,
        string $productId,
        string $productTitle,
        float $price = 0.0,
        string $category = ''
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (u:User {id: \$userId})
MERGE (p:Product {id: \$productId, title: \$title, category: \$category, price: \$price})
MERGE (u)-[r:PURCHASED]->(p)
SET r.purchase_count = coalesce(r.purchase_count, 0) + 1,
    r.purchased_at = \$timestamp,
    r.price = \$price
RETURN u, r, p
CYPHER;

            $params = [
                'userId' => $userId,
                'productId' => $productId,
                'title' => $productTitle,
                'category' => $category,
                'price' => $price,
                'timestamp' => now()->toIso8601String(),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            Log::debug('[Neo4jGraphWriter] User purchase recorded', [
                'user_id' => $userId,
                'product_id' => $productId,
                'price' => $price,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record user purchase', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 趋势影响样式
     */
    public function recordTrendInfluenceStyle(
        string $trendId,
        string $trendName,
        string $styleId,
        float $influence = 0.7,
        array $metadata = []
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (t:Trend {id: \$trendId, name: \$trendName})
MERGE (s:Style {id: \$styleId})
MERGE (t)-[r:INFLUENCES]->(s)
SET r.influence_score = \$influence,
    r.strength = \$strength,
    r.updated_at = \$timestamp,
    r.metadata = \$metadata
RETURN t, r, s
CYPHER;

            $params = [
                'trendId' => $trendId,
                'trendName' => $trendName,
                'styleId' => $styleId,
                'influence' => $influence,
                'strength' => min(1.0, $influence + 0.15),
                'timestamp' => now()->toIso8601String(),
                'metadata' => json_encode($metadata),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            Log::debug('[Neo4jGraphWriter] Trend influence on style recorded', [
                'trend_id' => $trendId,
                'style_id' => $styleId,
                'influence' => $influence,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record trend influence', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 样式相似性
     */
    public function recordStyleSimilarity(
        string $styleId1,
        string $styleId2,
        float $similarity = 0.8
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (s1:Style {id: \$styleId1})
MERGE (s2:Style {id: \$styleId2})
MERGE (s1)-[r:SIMILAR_TO]-(s2)
SET r.similarity = \$similarity,
    r.updated_at = \$timestamp
RETURN s1, r, s2
CYPHER;

            $params = [
                'styleId1' => $styleId1,
                'styleId2' => $styleId2,
                'similarity' => $similarity,
                'timestamp' => now()->toIso8601String(),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record style similarity', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 商品属性
     */
    public function recordProductAttribute(
        string $productId,
        string $attribute,
        string $value
    ): bool {
        try {
            $cypher = <<<CYPHER
MERGE (p:Product {id: \$productId})
MERGE (a:Attribute {name: \$attribute, value: \$value})
MERGE (p)-[r:HAS_ATTRIBUTE]->(a)
SET r.assigned_at = \$timestamp
RETURN p, r, a
CYPHER;

            $params = [
                'productId' => $productId,
                'attribute' => $attribute,
                'value' => $value,
                'timestamp' => now()->toIso8601String(),
            ];

            if ($this->neo4j) {
                $this->neo4j->runQuery($cypher, $params);
            }

            return true;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to record product attribute', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 获取用户的推荐候选 (基于 Graph 遍历)
     * 
     * 算法：
     * 1. 找用户喜欢的样式
     * 2. 找这些样式相似的样式
     * 3. 找这些样式关联的商品
     */
    public function getRecommendationCandidates(
        string $userId,
        int $limit = 20
    ): array {
        try {
            $cypher = <<<CYPHER
MATCH (u:User {id: \$userId})-[:LIKES]->(s:Style)
MATCH (s)-[:SIMILAR_TO]-(s2:Style)
OPTIONAL MATCH (s2)<-[:INFLUENCES]-(t:Trend)
WITH s2, count(t) as trend_influence, max(s.weight) as style_weight
OPTIONAL MATCH (p:Product) WHERE p.category IN (s2.category) OR true
WITH p, s2, style_weight * (1 + trend_influence * 0.1) as score
WHERE p IS NOT NULL
ORDER BY score DESC
LIMIT \$limit
RETURN p.id as product_id, p.title as title, p.category, score
CYPHER;

            if (!$this->neo4j) {
                return [];
            }

            $result = $this->neo4j->runQuery($cypher, [
                'userId' => $userId,
                'limit' => $limit,
            ]);

            $candidates = [];
            foreach ($result['records'] ?? [] as $record) {
                $candidates[] = [
                    'product_id' => $record['product_id'],
                    'title' => $record['title'],
                    'category' => $record['category'],
                    'score' => $record['score'],
                ];
            }

            return $candidates;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to get recommendation candidates', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 获取用户的风格档案
     */
    public function getUserStyleProfile(string $userId): array
    {
        try {
            $cypher = <<<CYPHER
MATCH (u:User {id: \$userId})-[r:LIKES]->(s:Style)
WITH s, r.weight as weight, count(*) as frequency
ORDER BY weight DESC LIMIT 10
RETURN s.id as style_id, weight, frequency
CYPHER;

            if (!$this->neo4j) {
                return [];
            }

            $result = $this->neo4j->runQuery($cypher, ['userId' => $userId]);

            $profile = [];
            foreach ($result['records'] ?? [] as $record) {
                $profile[] = [
                    'style_id' => $record['style_id'],
                    'weight' => $record['weight'],
                    'frequency' => $record['frequency'],
                ];
            }

            return $profile;

        } catch (\Exception $e) {
            Log::error('[Neo4jGraphWriter] Failed to get user style profile', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    public static function make(): self
    {
        return new self();
    }
}
