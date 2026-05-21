<?php

namespace App\AI\Embeddings;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FashionEmbeddingEngine
{
    protected array $embeddingCache;

    public function __construct()
    {
        $this->embeddingCache = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function embedProduct(array $product): array
    {
        $embeddingId = uniqid('product_emb_', true);

        Log::info('[FashionEmbeddingEngine] Embedding product', [
            'embedding_id' => $embeddingId,
            'product_id' => $product['id'] ?? 'unknown',
        ]);

        $text = $this->buildProductText($product);
        $vector = $this->generateEmbedding($text);

        $result = [
            'embedding_id' => $embeddingId,
            'product_id' => $product['id'] ?? null,
            'text' => $text,
            'vector' => $vector,
            'dimension' => count($vector),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->embeddingCache[$result['product_id']] = $result;

        return $result;
    }

    public function embedStyle(string $styleName, array $styleAttributes): array
    {
        $embeddingId = uniqid('style_emb_', true);

        $text = $this->buildStyleText($styleName, $styleAttributes);
        $vector = $this->generateEmbedding($text);

        return [
            'embedding_id' => $embeddingId,
            'style_name' => $styleName,
            'text' => $text,
            'vector' => $vector,
            'dimension' => count($vector),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function embedQuery(string $query): array
    {
        $embeddingId = uniqid('query_emb_', true);

        $vector = $this->generateEmbedding($query);

        return [
            'embedding_id' => $embeddingId,
            'type' => 'query',
            'text' => $query,
            'vector' => $vector,
            'dimension' => count($vector),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function calculateSimilarity(array $vector1, array $vector2): float
    {
        if (count($vector1) !== count($vector2)) {
            return 0.0;
        }

        $dotProduct = 0;
        $norm1 = 0;
        $norm2 = 0;

        foreach ($vector1 as $i => $val) {
            $dotProduct += $val * $vector2[$i];
            $norm1 += $val * $val;
            $norm2 += $vector2[$i] * $vector2[$i];
        }

        if ($norm1 == 0 || $norm2 == 0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($norm1) * sqrt($norm2));
    }

    protected function buildProductText(array $product): string
    {
        $parts = [];

        if (isset($product['name'])) {
            $parts[] = $product['name'];
        }

        if (isset($product['brand'])) {
            $parts[] = "by {$product['brand']}";
        }

        if (isset($product['description'])) {
            $parts[] = $product['description'];
        }

        if (isset($product['category'])) {
            $parts[] = "Category: {$product['category']}";
        }

        if (isset($product['style'])) {
            $parts[] = "Style: {$product['style']}";
        }

        if (isset($product['tags']) && is_array($product['tags'])) {
            $parts[] = "Tags: " . implode(', ', $product['tags']);
        }

        if (isset($product['color'])) {
            $parts[] = "Color: {$product['color']}";
        }

        if (isset($product['fabric'])) {
            $parts[] = "Fabric: {$product['fabric']}";
        }

        return implode('. ', $parts);
    }

    protected function buildStyleText(string $styleName, array $styleAttributes): string
    {
        $parts = [$styleName];

        if (isset($styleAttributes['vibe'])) {
            $parts[] = "Vibe: {$styleAttributes['vibe']}";
        }

        if (isset($styleAttributes['colors']) && is_array($styleAttributes['colors'])) {
            $parts[] = "Colors: " . implode(', ', $styleAttributes['colors']);
        }

        if (isset($styleAttributes['fabrics']) && is_array($styleAttributes['fabrics'])) {
            $parts[] = "Fabrics: " . implode(', ', $styleAttributes['fabrics']);
        }

        if (isset($styleAttributes['silhouettes']) && is_array($styleAttributes['silhouettes'])) {
            $parts[] = "Silhouettes: " . implode(', ', $styleAttributes['silhouettes']);
        }

        return implode('. ', $parts);
    }

    protected function generateEmbedding(string $text): array
    {
        $dimension = 384;
        $hash = md5($text);
        $vector = [];

        for ($i = 0; $i < $dimension; $i++) {
            $byte = hexdec(substr($hash, $i % 32, 1));
            $vector[] = ($byte / 15.0) - 0.5;
        }

        $norm = sqrt(array_sum(array_map(fn($x) => $x * $x, $vector)));
        if ($norm > 0) {
            $vector = array_map(fn($x) => $x / $norm, $vector);
        }

        return $vector;
    }

    public function getFromCache(string $productId): ?array
    {
        return $this->embeddingCache[$productId] ?? null;
    }

    public function clearCache(): void
    {
        $this->embeddingCache = [];
    }

    public function toArray(): array
    {
        return [
            'cached_embeddings_count' => count($this->embeddingCache),
            'cache_keys' => array_keys($this->embeddingCache),
        ];
    }
}
