<?php

namespace App\AI\Civilization\Knowledge;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationKnowledgeGraph
{
    protected string $graphId;
    protected array $config;
    protected array $nodes;
    protected array $edges;
    protected array $categories;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const CATEGORY_MARKET = 'market';
    public const CATEGORY_WAR = 'war';
    public const CATEGORY_FINANCE = 'finance';
    public const CATEGORY_HUMAN = 'human';
    public const CATEGORY_RISK = 'risk';
    public const CATEGORY_TECHNOLOGY = 'technology';
    public const CATEGORY_ECONOMICS = 'economics';

    public const EDGE_TYPE_CAUSES = 'causes';
    public const EDGE_TYPE_CORRELATES = 'correlates';
    public const EDGE_TYPE_IMPACTS = 'impacts';
    public const EDGE_TYPE_DEPENDS_ON = 'depends_on';
    public const EDGE_TYPE_PREDECESSOR = 'predecessor';

    public function __construct(array $config = [])
    {
        $this->graphId = uniqid('civilization_knowledge_', true);
        $this->config = array_merge([
            'max_nodes' => 100000,
            'max_edges' => 500000,
            'enable_auto_indexing' => true,
        ], $config);
        $this->nodes = [];
        $this->edges = [];
        $this->categories = $this->initializeCategories();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGraphId(): string
    {
        return $this->graphId;
    }

    protected function initializeCategories(): array
    {
        return [
            self::CATEGORY_MARKET => ['name' => 'Market Laws', 'count' => 0],
            self::CATEGORY_WAR => ['name' => 'War Laws', 'count' => 0],
            self::CATEGORY_FINANCE => ['name' => 'Financial Laws', 'count' => 0],
            self::CATEGORY_HUMAN => ['name' => 'Human Behavior Laws', 'count' => 0],
            self::CATEGORY_RISK => ['name' => 'Risk Propagation Laws', 'count' => 0],
            self::CATEGORY_TECHNOLOGY => ['name' => 'Technology Laws', 'count' => 0],
            self::CATEGORY_ECONOMICS => ['name' => 'Economic Laws', 'count' => 0],
        ];
    }

    public function addKnowledge(string $knowledgeId, string $category, array $data = []): array
    {
        Log::info("[CivilizationKnowledgeGraph] Adding knowledge", [
            'graph_id' => $this->graphId,
            'knowledge_id' => $knowledgeId,
            'category' => $category,
        ]);

        if (!isset($this->categories[$category])) {
            return [
                'status' => 'error',
                'error' => 'Invalid category',
            ];
        }

        $this->nodes[$knowledgeId] = array_merge([
            'knowledge_id' => $knowledgeId,
            'category' => $category,
            'added_at' => Carbon::now()->toDateTimeString(),
            'confidence' => 0.8,
            'access_count' => 0,
            'last_accessed' => null,
        ], $data);

        $this->categories[$category]['count']++;
        $this->updatedAt = Carbon::now();

        return $this->nodes[$knowledgeId];
    }

    public function addRelationship(string $fromId, string $toId, string $type, float $strength = 0.5): array
    {
        if (!isset($this->nodes[$fromId]) || !isset($this->nodes[$toId])) {
            return [
                'status' => 'error',
                'error' => 'One or both nodes not found',
            ];
        }

        $edgeId = "{$fromId}_{$toId}_{$type}";

        $this->edges[$edgeId] = [
            'edge_id' => $edgeId,
            'from' => $fromId,
            'to' => $toId,
            'type' => $type,
            'strength' => max(0.0, min(1.0, $strength)),
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->updatedAt = Carbon::now();

        return $this->edges[$edgeId];
    }

    public function getKnowledge(string $knowledgeId): ?array
    {
        if (!isset($this->nodes[$knowledgeId])) {
            return null;
        }

        $this->nodes[$knowledgeId]['access_count']++;
        $this->nodes[$knowledgeId]['last_accessed'] = Carbon::now()->toDateTimeString();
        $this->updatedAt = Carbon::now();

        return $this->nodes[$knowledgeId];
    }

    public function queryByCategory(string $category, int $limit = 100): array
    {
        $results = [];
        foreach ($this->nodes as $knowledgeId => $node) {
            if ($node['category'] === $category) {
                $results[$knowledgeId] = $node;
            }
        }

        usort($results, fn($a, $b) => $b['confidence'] <=> $a['confidence']);
        return array_slice($results, 0, $limit);
    }

    public function findRelated(string $knowledgeId, int $depth = 2, int $limit = 50): array
    {
        $visited = [$knowledgeId];
        $related = [];
        $queue = [[$knowledgeId, 0]];

        while (!empty($queue)) {
            [$currentId, $currentDepth] = array_shift($queue);

            if ($currentDepth > $depth) continue;
            if (count($related) >= $limit) break;

            foreach ($this->edges as $edge) {
                if ($edge['from'] === $currentId && !in_array($edge['to'], $visited)) {
                    $visited[] = $edge['to'];
                    $related[] = [
                        'knowledge_id' => $edge['to'],
                        'node' => $this->nodes[$edge['to']] ?? null,
                        'relationship' => $edge,
                        'depth' => $currentDepth + 1,
                    ];
                    $queue[] = [$edge['to'], $currentDepth + 1];
                }
                if ($edge['to'] === $currentId && !in_array($edge['from'], $visited)) {
                    $visited[] = $edge['from'];
                    $related[] = [
                        'knowledge_id' => $edge['from'],
                        'node' => $this->nodes[$edge['from']] ?? null,
                        'relationship' => $edge,
                        'depth' => $currentDepth + 1,
                    ];
                    $queue[] = [$edge['from'], $currentDepth + 1];
                }
            }
        }

        return $related;
    }

    public function getMarketLaws(int $limit = 50): array
    {
        return $this->queryByCategory(self::CATEGORY_MARKET, $limit);
    }

    public function getWarLaws(int $limit = 50): array
    {
        return $this->queryByCategory(self::CATEGORY_WAR, $limit);
    }

    public function getFinanceLaws(int $limit = 50): array
    {
        return $this->queryByCategory(self::CATEGORY_FINANCE, $limit);
    }

    public function getHumanBehaviorLaws(int $limit = 50): array
    {
        return $this->queryByCategory(self::CATEGORY_HUMAN, $limit);
    }

    public function getRiskPropagationLaws(int $limit = 50): array
    {
        return $this->queryByCategory(self::CATEGORY_RISK, $limit);
    }

    public function inferConsequences(string $eventId, int $steps = 3): array
    {
        $inference = [
            'inference_id' => uniqid('inference_', true),
            'starting_event' => $eventId,
            'steps' => [],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $currentEvent = $eventId;
        for ($step = 1; $step <= $steps; $step++) {
            $related = $this->findRelated($currentEvent, 1, 20);
            $consequences = [];

            foreach ($related as $rel) {
                if ($rel['relationship']['type'] === self::EDGE_TYPE_CAUSES && $rel['relationship']['strength'] > 0.5) {
                    $consequences[] = $rel;
                }
            }

            if (empty($consequences)) break;

            $inference['steps'][$step] = [
                'step' => $step,
                'consequences' => $consequences,
            ];

            $currentEvent = $consequences[0]['knowledge_id'] ?? $currentEvent;
        }

        return $inference;
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getEdges(): array
    {
        return $this->edges;
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'config' => $this->config,
            'nodes_count' => count($this->nodes),
            'edges_count' => count($this->edges),
            'categories' => $this->categories,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Knowledge Graph】\n";
        $text .= "Graph ID: {$this->graphId}\n";
        $text .= "Knowledge Nodes: " . count($this->nodes) . "\n";
        $text .= "Relationships: " . count($this->edges) . "\n";
        $text .= "Categories:\n";
        foreach ($this->categories as $catId => $cat) {
            $text .= "  - {$cat['name']}: {$cat['count']} laws\n";
        }
        $text .= "🌌 Purpose: Stores market laws, war laws, financial laws, human behavior laws, risk propagation laws\n";

        return $text;
    }
}
