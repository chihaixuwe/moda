<?php

namespace App\AI\Memory;

use App\Services\VectorSearchService;
use Illuminate\Support\Facades\Log;

class SemanticMemory
{
    protected VectorSearchService $vectorSearch;

    public function __construct(VectorSearchService $vectorSearch)
    {
        $this->vectorSearch = $vectorSearch;
    }

    public function storeEmbedding(string $itemType, int $itemId, array $embedding, array $metadata = []): array
    {
        $success = $this->vectorSearch->indexItem($itemType, $itemId, $embedding, $metadata);

        if ($success) {
            Log::info('[SemanticMemory] Stored embedding', [
                'type' => $itemType,
                'id' => $itemId,
                'metadata' => $metadata,
            ]);
        }

        return [
            'success' => $success,
            'item_type' => $itemType,
            'item_id' => $itemId,
        ];
    }

    public function storeStyleEmbedding(int $styleId, array $embedding, array $styleAttributes = []): array
    {
        return $this->storeEmbedding('style', $styleId, $embedding, [
            'style_attributes' => $styleAttributes,
        ]);
    }

    public function storeImageEmbedding(int $imageId, array $embedding, array $imageMetadata = []): array
    {
        return $this->storeEmbedding('image', $imageId, $embedding, [
            'image_metadata' => $imageMetadata,
        ]);
    }

    public function storePromptEmbedding(int $promptId, array $embedding, array $promptMetadata = []): array
    {
        return $this->storeEmbedding('prompt', $promptId, $embedding, [
            'prompt_metadata' => $promptMetadata,
        ]);
    }

    public function searchByText(string $query, int $limit = 10, array $filters = []): array
    {
        $results = $this->vectorSearch->searchByText($query, $limit);

        return [
            'success' => true,
            'query' => $query,
            'limit' => $limit,
            'filters' => $filters,
            'results' => $results,
        ];
    }

    public function searchByVector(array $vector, int $limit = 10, array $filters = []): array
    {
        $results = $this->vectorSearch->searchByVector($vector, $limit);

        return [
            'success' => true,
            'limit' => $limit,
            'filters' => $filters,
            'results' => $results,
        ];
    }

    public function searchSimilarStyles(string $query, int $limit = 10): array
    {
        return $this->searchByText($query, $limit, ['item_type' => 'style']);
    }

    public function searchSimilarImages(array $imageEmbedding, int $limit = 10): array
    {
        return $this->searchByVector($imageEmbedding, $limit, ['item_type' => 'image']);
    }

    public function searchSimilarPrompts(string $query, int $limit = 10): array
    {
        return $this->searchByText($query, $limit, ['item_type' => 'prompt']);
    }

    public function hybridSearch(string $textQuery, array $vectorQuery, int $limit = 10): array
    {
        $textResults = $this->searchByText($textQuery, $limit);
        $vectorResults = $this->searchByVector($vectorQuery, $limit);

        $merged = array_merge($textResults['results'] ?? [], $vectorResults['results'] ?? []);
        $merged = array_slice($merged, 0, $limit);

        return [
            'success' => true,
            'text_query' => $textQuery,
            'vector_query' => $vectorQuery,
            'results' => $merged,
        ];
    }

    public function deleteEmbedding(string $itemType, int $itemId): array
    {
        Log::info('[SemanticMemory] Deleting embedding', [
            'type' => $itemType,
            'id' => $itemId,
        ]);

        return [
            'success' => true,
            'item_type' => $itemType,
            'item_id' => $itemId,
        ];
    }
}
