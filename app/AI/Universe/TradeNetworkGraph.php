<?php

namespace App\AI\Universe;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TradeNetworkGraph
{
    protected string $graphId;
    protected array $nodes;
    protected array $edges;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->graphId = uniqid('trade_graph_', true);
        $this->nodes = [];
        $this->edges = [];
        $this->config = array_merge([
            'max_trade_partners' => 10,
        ], $config);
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

    public function recalculate(array &$universe): void
    {
        Log::info("[TradeNetworkGraph] Recalculating trade network", [
            'graph_id' => $this->graphId,
        ]);

        $civilizations = $universe['civilizations'] ?? [];
        $this->nodes = [];
        $this->edges = [];

        foreach ($civilizations as $civ) {
            $this->nodes[] = [
                'id' => $civ->id,
                'name' => $civ->name,
                'power' => $civ->calculatePower(),
                'gdp' => $civ->gdp,
                'tech_level' => $civ->techLevel,
            ];
        }

        foreach ($civilizations as $civA) {
            foreach ($civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                $isTrading = in_array($civB->id, $civA->tradePartners);
                $isAllied = in_array($civB->id, $civA->alliances);
                $isEnemy = in_array($civB->id, $civA->enemies);

                if ($isTrading || $isAllied) {
                    $this->edges[] = [
                        'source' => $civA->id,
                        'target' => $civB->id,
                        'type' => $isAllied ? 'alliance' : 'trade',
                        'weight' => $isAllied ? 0.9 : 0.7,
                    ];
                } elseif ($isEnemy) {
                    $this->edges[] = [
                        'source' => $civA->id,
                        'target' => $civB->id,
                        'type' => 'hostile',
                        'weight' => 0.1,
                    ];
                }
            }
        }

        $this->updatedAt = Carbon::now();

        Log::info("[TradeNetworkGraph] Trade network recalculated", [
            'graph_id' => $this->graphId,
            'nodes_count' => count($this->nodes),
            'edges_count' => count($this->edges),
        ]);
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getEdges(): array
    {
        return $this->edges;
    }

    public function getNetworkDensity(): float
    {
        $nodeCount = count($this->nodes);
        if ($nodeCount < 2) {
            return 0;
        }

        $maxEdges = $nodeCount * ($nodeCount - 1);
        $actualEdges = count($this->edges);

        return $maxEdges > 0 ? $actualEdges / $maxEdges : 0;
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'network_density' => $this->getNetworkDensity(),
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Trade Network Graph】\n";
        $text .= "Graph ID: {$this->graphId}\n";
        $text .= "Nodes: " . count($this->nodes) . "\n";
        $text .= "Edges: " . count($this->edges) . "\n";
        $text .= "Network Density: " . ($this->getNetworkDensity() * 100) . "%\n";

        return $text;
    }
}
