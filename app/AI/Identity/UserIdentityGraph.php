<?php

namespace App\AI\Identity;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UserIdentityGraph
{
    protected string $graphId;

    protected ?string $userId;

    protected array $identityNodes;

    protected array $identityEdges;

    protected array $identityHistory;

    public const NODE_TYPE_USER = 'user';
    public const NODE_TYPE_STYLE = 'style';
    public const NODE_TYPE_BRAND = 'brand';
    public const NODE_TYPE_COLOR = 'color';
    public const NODE_TYPE_FABRIC = 'fabric';
    public const NODE_TYPE_CATEGORY = 'category';
    public const NODE_TYPE_OCCASION = 'occasion';
    public const NODE_TYPE_TREND = 'trend';

    public const EDGE_TYPE_PREFERS = 'PREFERS';
    public const EDGE_TYPE_OWNS = 'OWNS';
    public const EDGE_TYPE_WEARS = 'WEARS';
    public const EDGE_TYPE_LIKES = 'LIKES';
    public const EDGE_TYPE_DISLIKES = 'DISLIKES';
    public const EDGE_TYPE_SIMILAR_TO = 'SIMILAR_TO';
    public const EDGE_TYPE_INFLUENCED_BY = 'INFLUENCED_BY';

    public function __construct(string $userId = null)
    {
        $this->graphId = uniqid('user_identity_graph_', true);
        $this->userId = $userId;
        $this->identityNodes = [];
        $this->identityEdges = [];
        $this->identityHistory = [];

        Log::info('[UserIdentityGraph] User Identity Graph initialized', [
            'graph_id' => $this->graphId,
        ]);
    }

    public static function make(string $userId = null): self
    {
        return new self($userId);
    }

    public function setUserId(string $userId): void
    {
        $this->userId = $userId;
    }

    public function initializeUser(string $userId, array $initialData = []): array
    {
        $initializationId = uniqid('init_', true);

        Log::info('[UserIdentityGraph] Initializing user identity', [
            'initialization_id' => $initializationId,
            'user_id' => $userId,
        ]);

        $userNode = [
            'node_id' => 'user_' . $userId,
            'type' => self::NODE_TYPE_USER,
            'user_id' => $userId,
            'properties' => [
                'created_at' => Carbon::now()->toDateTimeString(),
                'initial_data' => $initialData,
                'identity_phase' => 'exploration',
            ],
            'confidence' => 0.3,
        ];

        $this->identityNodes[$userNode['node_id']] = $userNode;

        $this->recordIdentityChange($userId, 'initialized', $userNode);

        return [
            'initialization_id' => $initializationId,
            'graph_id' => $this->graphId,
            'user_id' => $userId,
            'user_node' => $userNode,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function addPreference(string $userId, string $targetType, string $targetId, string $edgeType, float $weight = 1.0, array $metadata = []): array
    {
        $preferenceId = uniqid('pref_', true);

        Log::info('[UserIdentityGraph] Adding preference', [
            'preference_id' => $preferenceId,
            'user_id' => $userId,
            'target_type' => $targetType,
            'edge_type' => $edgeType,
            'weight' => $weight,
        ]);

        $userNodeId = 'user_' . $userId;
        $targetNodeId = $targetType . '_' . $targetId;

        if (!isset($this->identityNodes[$userNodeId])) {
            $this->initializeUser($userId);
        }

        if (!isset($this->identityNodes[$targetNodeId])) {
            $this->identityNodes[$targetNodeId] = [
                'node_id' => $targetNodeId,
                'type' => $targetType,
                'target_id' => $targetId,
                'properties' => [
                    'first_seen_at' => Carbon::now()->toDateTimeString(),
                ],
            ];
        }

        $edgeId = uniqid('edge_', true);
        $edge = [
            'edge_id' => $edgeId,
            'from' => $userNodeId,
            'to' => $targetNodeId,
            'type' => $edgeType,
            'weight' => $weight,
            'properties' => array_merge([
                'created_at' => Carbon::now()->toDateTimeString(),
                'last_updated_at' => Carbon::now()->toDateTimeString(),
            ], $metadata),
        ];

        $this->identityEdges[$edgeId] = $edge;

        $this->recordIdentityChange($userId, 'preference_added', $edge);

        return [
            'preference_id' => $preferenceId,
            'edge_id' => $edgeId,
            'user_id' => $userId,
            'target_id' => $targetId,
            'edge_type' => $edgeType,
            'weight' => $weight,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function updatePreference(string $edgeId, float $newWeight, array $metadata = []): array
    {
        if (!isset($this->identityEdges[$edgeId])) {
            return [
                'success' => false,
                'error' => 'Edge not found',
            ];
        }

        $edge = &$this->identityEdges[$edgeId];
        $oldWeight = $edge['weight'];
        $edge['weight'] = $newWeight;
        $edge['properties']['last_updated_at'] = Carbon::now()->toDateTimeString();
        $edge['properties'] = array_merge($edge['properties'], $metadata);

        Log::info('[UserIdentityGraph] Preference updated', [
            'edge_id' => $edgeId,
            'old_weight' => $oldWeight,
            'new_weight' => $newWeight,
        ]);

        return [
            'success' => true,
            'edge_id' => $edgeId,
            'old_weight' => $oldWeight,
            'new_weight' => $newWeight,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getUserIdentity(string $userId): array
    {
        $userNodeId = 'user_' . $userId;

        if (!isset($this->identityNodes[$userNodeId])) {
            return [
                'success' => false,
                'error' => 'User not found in identity graph',
            ];
        }

        $userNode = $this->identityNodes[$userNodeId];
        $preferences = $this->getUserPreferences($userId);
        $identitySummary = $this->summarizeIdentity($userId);

        return [
            'success' => true,
            'graph_id' => $this->graphId,
            'user_id' => $userId,
            'user_node' => $userNode,
            'preferences' => $preferences,
            'identity_summary' => $identitySummary,
            'identity_phase' => $this->calculateIdentityPhase($userId),
            'confidence' => $this->calculateIdentityConfidence($userId),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function getUserPreferences(string $userId): array
    {
        $userNodeId = 'user_' . $userId;
        $preferences = [];

        foreach ($this->identityEdges as $edge) {
            if ($edge['from'] === $userNodeId) {
                $targetNode = $this->identityNodes[$edge['to']] ?? null;

                $preferences[] = [
                    'edge_id' => $edge['edge_id'],
                    'edge_type' => $edge['type'],
                    'target_type' => $targetNode['type'] ?? 'unknown',
                    'target_id' => $targetNode['target_id'] ?? 'unknown',
                    'weight' => $edge['weight'],
                    'properties' => $edge['properties'],
                ];
            }
        }

        usort($preferences, fn($a, $b) => $b['weight'] <=> $a['weight']);

        return $preferences;
    }

    protected function summarizeIdentity(string $userId): array
    {
        $preferences = $this->getUserPreferences($userId);

        $summary = [
            'top_styles' => [],
            'top_brands' => [],
            'top_colors' => [],
            'top_categories' => [],
            'top_occasions' => [],
        ];

        foreach ($preferences as $pref) {
            $targetType = $pref['target_type'];
            $targetId = $pref['target_id'];
            $weight = $pref['weight'];

            switch ($targetType) {
                case self::NODE_TYPE_STYLE:
                    $summary['top_styles'][$targetId] = ($summary['top_styles'][$targetId] ?? 0) + $weight;
                    break;
                case self::NODE_TYPE_BRAND:
                    $summary['top_brands'][$targetId] = ($summary['top_brands'][$targetId] ?? 0) + $weight;
                    break;
                case self::NODE_TYPE_COLOR:
                    $summary['top_colors'][$targetId] = ($summary['top_colors'][$targetId] ?? 0) + $weight;
                    break;
                case self::NODE_TYPE_CATEGORY:
                    $summary['top_categories'][$targetId] = ($summary['top_categories'][$targetId] ?? 0) + $weight;
                    break;
                case self::NODE_TYPE_OCCASION:
                    $summary['top_occasions'][$targetId] = ($summary['top_occasions'][$targetId] ?? 0) + $weight;
                    break;
            }
        }

        foreach (['top_styles', 'top_brands', 'top_colors', 'top_categories', 'top_occasions'] as $key) {
            arsort($summary[$key]);
            $summary[$key] = array_slice($summary[$key], 0, 10, true);
        }

        return $summary;
    }

    protected function calculateIdentityPhase(string $userId): string
    {
        $preferences = $this->getUserPreferences($userId);
        $count = count($preferences);

        if ($count < 10) {
            return 'exploration';
        }

        if ($count < 30) {
            return 'discovery';
        }

        if ($count < 60) {
            return 'refinement';
        }

        if ($count < 100) {
            return 'specialization';
        }

        return 'mastery';
    }

    protected function calculateIdentityConfidence(string $userId): float
    {
        $preferences = $this->getUserPreferences($userId);
        $count = count($preferences);

        return min(0.95, 0.2 + ($count * 0.008));
    }

    protected function recordIdentityChange(string $userId, string $changeType, array $data): void
    {
        $this->identityHistory[] = [
            'user_id' => $userId,
            'change_type' => $changeType,
            'data' => $data,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->identityHistory) > 10000) {
            array_shift($this->identityHistory);
        }
    }

    public function getIdentityNodes(): array
    {
        return $this->identityNodes;
    }

    public function getIdentityEdges(): array
    {
        return $this->identityEdges;
    }

    public function getIdentityHistory(string $userId = null, int $limit = 50): array
    {
        $history = $this->identityHistory;

        if ($userId) {
            $history = array_filter($history, fn($h) => $h['user_id'] === $userId);
        }

        return array_slice(array_reverse($history), 0, $limit);
    }

    public function addInfluence(string $type, string $source, float $strength = 0.5): array
    {
        $influenceId = uniqid('influence_', true);
        
        $sourceNodeId = 'influence_' . $source . '_' . $type;
        
        if (!isset($this->identityNodes[$sourceNodeId])) {
            $this->identityNodes[$sourceNodeId] = [
                'node_id' => $sourceNodeId,
                'type' => 'influence',
                'influence_type' => $type,
                'source' => $source,
                'properties' => [
                    'first_seen_at' => Carbon::now()->toDateTimeString(),
                ],
            ];
        }

        $edgeId = uniqid('edge_', true);
        $edge = [
            'edge_id' => $edgeId,
            'from' => $sourceNodeId,
            'to' => 'user_' . $this->userId,
            'type' => self::EDGE_TYPE_INFLUENCED_BY,
            'weight' => $strength,
            'properties' => [
                'created_at' => Carbon::now()->toDateTimeString(),
                'last_updated_at' => Carbon::now()->toDateTimeString(),
            ],
        ];

        $this->identityEdges[$edgeId] = $edge;

        return [
            'influence_id' => $influenceId,
            'edge_id' => $edgeId,
            'type' => $type,
            'source' => $source,
            'strength' => $strength,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'nodes_count' => count($this->identityNodes),
            'edges_count' => count($this->identityEdges),
            'history_count' => count($this->identityHistory),
        ];
    }
}
