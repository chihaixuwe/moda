<?php

namespace App\AI\Vector;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QdrantClient
{
    protected ?string $host;
    protected ?int $port;
    protected ?string $apiKey;
    protected string $baseUrl;
    protected bool $enabled;

    public const COLLECTION_FASHION_ITEMS = 'fashion_items';
    public const COLLECTION_TRENDS = 'trends';
    public const COLLECTION_USER_STYLES = 'user_styles';
    public const COLLECTION_IMAGES = 'fashion_images';

    public function __construct(?AIConfigCenter $config = null)
    {
        $config = $config ?? AIConfigCenter::make();
        $qdrantConfig = $config->getProvider(AIConfigCenter::PROVIDER_QDRANT);

        $this->enabled = $qdrantConfig['enabled'] ?? false;
        $this->host = $qdrantConfig['host'] ?? 'localhost';
        $this->port = $qdrantConfig['port'] ?? 6333;
        $this->apiKey = $qdrantConfig['api_key'] ?? null;
        $this->baseUrl = "http://{$this->host}:{$this->port}";

        Log::info('[QdrantClient] Initialized', [
            'enabled' => $this->enabled,
            'host' => $this->host,
            'port' => $this->port,
        ]);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function healthCheck(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/healthz");
            return $response->successful();
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Health check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function createCollection(string $collectionName, int $vectorSize = 1536, string $distance = 'Cosine'): bool
    {
        if (!$this->enabled) {
            Log::warning('[QdrantClient] Qdrant is disabled');
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->put("{$this->baseUrl}/collections/{$collectionName}", [
                    'vectors' => [
                        'size' => $vectorSize,
                        'distance' => $distance,
                    ],
                ]);

            if ($response->successful()) {
                Log::info('[QdrantClient] Collection created', ['collection' => $collectionName]);
                return true;
            }

            Log::error('[QdrantClient] Failed to create collection', [
                'collection' => $collectionName,
                'response' => $response->body(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error creating collection', [
                'collection' => $collectionName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function deleteCollection(string $collectionName): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->delete("{$this->baseUrl}/collections/{$collectionName}");

            if ($response->successful()) {
                Log::info('[QdrantClient] Collection deleted', ['collection' => $collectionName]);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error deleting collection', [
                'collection' => $collectionName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function collectionExists(string $collectionName): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/collections/{$collectionName}");

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function listCollections(): array
    {
        if (!$this->enabled) {
            return [];
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/collections");

            if ($response->successful()) {
                $data = $response->json();
                return $data['result']['collections'] ?? [];
            }

            return [];
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error listing collections', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function upsert(string $collectionName, array $points): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->put("{$this->baseUrl}/collections/{$collectionName}/points", [
                    'points' => $points,
                ]);

            if ($response->successful()) {
                Log::debug('[QdrantClient] Points upserted', [
                    'collection' => $collectionName,
                    'count' => count($points),
                ]);
                return true;
            }

            Log::error('[QdrantClient] Failed to upsert points', [
                'collection' => $collectionName,
                'response' => $response->body(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error upserting points', [
                'collection' => $collectionName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function search(string $collectionName, array $vector, int $limit = 10, float $scoreThreshold = 0.0, array $filter = []): array
    {
        if (!$this->enabled) {
            return [];
        }

        try {
            $payload = [
                'vector' => $vector,
                'limit' => $limit,
                'with_payload' => true,
                'score_threshold' => $scoreThreshold,
            ];

            if (!empty($filter)) {
                $payload['filter'] = $filter;
            }

            $response = Http::withHeaders($this->getHeaders())
                ->post("{$this->baseUrl}/collections/{$collectionName}/points/search", $payload);

            if ($response->successful()) {
                $data = $response->json();
                return $data['result'] ?? [];
            }

            Log::error('[QdrantClient] Search failed', [
                'collection' => $collectionName,
                'response' => $response->body(),
            ]);
            return [];
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error searching', [
                'collection' => $collectionName,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    public function getPoint(string $collectionName, int|string $pointId): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/collections/{$collectionName}/points/{$pointId}");

            if ($response->successful()) {
                $data = $response->json();
                return $data['result'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error getting point', [
                'collection' => $collectionName,
                'point_id' => $pointId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function deletePoint(string $collectionName, int|string $pointId): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->post("{$this->baseUrl}/collections/{$collectionName}/points/delete", [
                    'points' => [$pointId],
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('[QdrantClient] Error deleting point', [
                'collection' => $collectionName,
                'point_id' => $pointId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getCollectionInfo(string $collectionName): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/collections/{$collectionName}");

            if ($response->successful()) {
                $data = $response->json();
                return $data['result'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function createFashionItemPoint(
        string $itemId,
        array $vector,
        array $payload
    ): array {
        return [
            'id' => $itemId,
            'vector' => $vector,
            'payload' => array_merge($payload, [
                'indexed_at' => Carbon::now()->toDateTimeString(),
                'type' => 'fashion_item',
            ]),
        ];
    }

    public function createTrendPoint(
        string $trendId,
        array $vector,
        array $payload
    ): array {
        return [
            'id' => $trendId,
            'vector' => $vector,
            'payload' => array_merge($payload, [
                'indexed_at' => Carbon::now()->toDateTimeString(),
                'type' => 'trend',
            ]),
        ];
    }

    public function createUserStylePoint(
        string $userId,
        array $vector,
        array $payload
    ): array {
        return [
            'id' => $userId,
            'vector' => $vector,
            'payload' => array_merge($payload, [
                'indexed_at' => Carbon::now()->toDateTimeString(),
                'type' => 'user_style',
            ]),
        ];
    }

    public function initializeCollections(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $collections = [
            self::COLLECTION_FASHION_ITEMS => 1536,
            self::COLLECTION_TRENDS => 1536,
            self::COLLECTION_USER_STYLES => 1536,
            self::COLLECTION_IMAGES => 1024,
        ];

        $success = true;

        foreach ($collections as $name => $size) {
            if (!$this->collectionExists($name)) {
                if (!$this->createCollection($name, $size)) {
                    $success = false;
                }
            }
        }

        return $success;
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Content-Type' => 'application/json',
        ];

        if ($this->apiKey) {
            $headers['api-key'] = $this->apiKey;
        }

        return $headers;
    }

    public function getStatus(): array
    {
        return [
            'enabled' => $this->enabled,
            'health' => $this->healthCheck(),
            'host' => $this->host,
            'port' => $this->port,
            'collections' => $this->listCollections(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public static function make(?AIConfigCenter $config = null): self
    {
        return new self($config);
    }
}
