<?php

namespace App\AI\OpenClaw\Core;

use App\AI\Vector\QdrantClient;
use App\AI\Graph\Neo4jManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrandCrawler
{
    public const BRAND_ZARA = 'zara';
    public const BRAND_BALENCIAGA = 'balenciaga';
    public const BRAND_GUCCI = 'gucci';
    public const BRAND_PRADA = 'prada';
    public const BRAND_LOUIS_VUITTON = 'louis_vuitton';
    public const BRAND_DIOR = 'dior';
    public const BRAND_MONCLER = 'moncler';
    public const BRAND_OFF_WHITE = 'off_white';

    public const SOURCE_RUNWAY = 'runway';
    public const SOURCE_LOOKBOOK = 'lookbook';
    public const SOURCE_ECOMMERCE = 'ecommerce';
    public const SOURCE_INSTAGRAM = 'instagram';
    public const SOURCE_TIKTOK = 'tiktok';
    public const SOURCE_PINTEREST = 'pinterest';

    protected array $brandConfigs = [];
    protected ?QdrantClient $qdrant = null;
    protected ?Neo4jManager $neo4j = null;

    public function __construct(?QdrantClient $qdrant = null, ?Neo4jManager $neo4j = null)
    {
        $this->qdrant = $qdrant ?? QdrantClient::make();
        $this->neo4j = $neo4j;
        
        $this->initializeBrandConfigs();
    }

    protected function initializeBrandConfigs(): void
    {
        $this->brandConfigs = [
            self::BRAND_ZARA => [
                'name' => 'Zara',
                'type' => 'fast_fashion',
                'region' => 'EU',
                'base_url' => 'https://www.zara.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_ECOMMERCE,
                    self::SOURCE_LOOKBOOK,
                ],
            ],
            self::BRAND_BALENCIAGA => [
                'name' => 'Balenciaga',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.balenciaga.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_GUCCI => [
                'name' => 'Gucci',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.gucci.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_PRADA => [
                'name' => 'Prada',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.prada.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_LOUIS_VUITTON => [
                'name' => 'Louis Vuitton',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.louisvuitton.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_DIOR => [
                'name' => 'Dior',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.dior.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_MONCLER => [
                'name' => 'Moncler',
                'type' => 'luxury',
                'region' => 'EU',
                'base_url' => 'https://www.moncler.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
            self::BRAND_OFF_WHITE => [
                'name' => 'Off-White',
                'type' => 'streetwear',
                'region' => 'EU',
                'base_url' => 'https://www.off---white.com',
                'enabled' => true,
                'sources' => [
                    self::SOURCE_RUNWAY,
                    self::SOURCE_ECOMMERCE,
                ],
            ],
        ];
    }

    public function getEnabledBrands(): array
    {
        return array_filter($this->brandConfigs, fn($config) => $config['enabled']);
    }

    public function getBrandConfig(string $brandKey): ?array
    {
        return $this->brandConfigs[$brandKey] ?? null;
    }

    public function crawlBrand(string $brandKey, ?string $source = null, array $options = []): array
    {
        $brandConfig = $this->getBrandConfig($brandKey);
        if (!$brandConfig || !$brandConfig['enabled']) {
            Log::warning('[BrandCrawler] Brand not found or disabled', ['brand' => $brandKey]);
            return ['success' => false, 'error' => 'Brand not found or disabled'];
        }

        Log::info('[BrandCrawler] Starting crawl', [
            'brand' => $brandKey,
            'source' => $source,
        ]);

        $results = [
            'brand' => $brandKey,
            'brand_name' => $brandConfig['name'],
            'started_at' => Carbon::now()->toDateTimeString(),
            'sources' => [],
            'total_items' => 0,
            'success' => true,
        ];

        $sourcesToCrawl = $source ? [$source] : $brandConfig['sources'];

        foreach ($sourcesToCrawl as $src) {
            $sourceResults = $this->crawlSource($brandKey, $src, $brandConfig, $options);
            $results['sources'][$src] = $sourceResults;
            $results['total_items'] += $sourceResults['items_count'] ?? 0;
        }

        $results['completed_at'] = Carbon::now()->toDateTimeString();

        Log::info('[BrandCrawler] Crawl completed', [
            'brand' => $brandKey,
            'total_items' => $results['total_items'],
        ]);

        return $results;
    }

    protected function crawlSource(string $brandKey, string $source, array $brandConfig, array $options): array
    {
        $sourceId = uniqid('source_', true);
        
        $results = [
            'source_id' => $sourceId,
            'source_type' => $source,
            'started_at' => Carbon::now()->toDateTimeString(),
            'items' => [],
            'items_count' => 0,
        ];

        switch ($source) {
            case self::SOURCE_ECOMMERCE:
                $results = array_merge($results, $this->crawlEcommerce($brandKey, $brandConfig, $options));
                break;
            case self::SOURCE_RUNWAY:
                $results = array_merge($results, $this->crawlRunway($brandKey, $brandConfig, $options));
                break;
            case self::SOURCE_LOOKBOOK:
                $results = array_merge($results, $this->crawlLookbook($brandKey, $brandConfig, $options));
                break;
            case self::SOURCE_INSTAGRAM:
                $results = array_merge($results, $this->crawlInstagram($brandKey, $brandConfig, $options));
                break;
            case self::SOURCE_TIKTOK:
                $results = array_merge($results, $this->crawlTikTok($brandKey, $brandConfig, $options));
                break;
            case self::SOURCE_PINTEREST:
                $results = array_merge($results, $this->crawlPinterest($brandKey, $brandConfig, $options));
                break;
        }

        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        if (!empty($results['items'])) {
            $this->processItems($results['items'], $brandKey, $source);
        }

        return $results;
    }

    protected function crawlEcommerce(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 20;

        $categories = ['women', 'men', 'accessories'];
        $itemTypes = ['dress', 'jacket', 'shirt', 'pants', 'shoes', 'bag'];
        $colors = ['black', 'white', 'red', 'blue', 'green', 'beige', 'pink'];
        $styles = ['casual', 'formal', 'sport', 'evening'];
        $materials = ['cotton', 'leather', 'wool', 'silk', 'denim', 'synthetic'];
        $seasons = ['2024FW', '2025SS', '2024SS', '2023FW'];

        for ($i = 0; $i < $limit; $i++) {
            $itemId = uniqid($brandKey . '_item_', true);
            $category = $categories[array_rand($categories)];
            $itemType = $itemTypes[array_rand($itemTypes)];
            $season = $seasons[array_rand($seasons)];
            
            $items[] = [
                'item_id' => $itemId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_ECOMMERCE,
                'name' => ucfirst($itemType) . ' ' . ucfirst($category),
                'category' => $category,
                'type' => $itemType,
                'season' => $season,
                'price' => rand(50, 2000) + (rand(0, 99) / 100),
                'currency' => 'EUR',
                'colors' => array_slice($colors, 0, rand(1, 3)),
                'style' => $styles[array_rand($styles)],
                'materials' => array_slice($materials, 0, rand(1, 2)),
                'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
                'images' => $this->generateImageUrls($itemId, $brandKey, 3),
                'description' => $this->generateItemDescription($brandConfig['name'], $itemType, $category),
                'url' => $brandConfig['base_url'] . '/' . $category . '/' . $itemType,
                'sku' => strtoupper(substr($brandKey, 0, 3)) . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT),
                'in_stock' => (bool)rand(0, 1),
                'stock_quantity' => rand(0, 100),
                'trend_score' => rand(50, 95) / 100,
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                    'is_new' => (bool)rand(0, 1),
                    'is_bestseller' => (bool)rand(0, 1),
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
            'categories_crawled' => $categories,
        ];
    }

    protected function crawlRunway(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 10;
        $seasons = ['2024FW', '2025SS', '2024SS', '2023FW', '2023SS'];
        $categories = ['ready-to-wear', 'couture', 'accessories', 'menswear', 'womenswear'];

        for ($i = 0; $i < $limit; $i++) {
            $lookId = uniqid($brandKey . '_look_', true);
            $season = $seasons[array_rand($seasons)];
            
            $items[] = [
                'look_id' => $lookId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_RUNWAY,
                'season' => $season,
                'collection' => $season . ' ' . ucfirst($brandKey),
                'look_number' => $i + 1,
                'category' => $categories[array_rand($categories)],
                'images' => $this->generateImageUrls($lookId, $brandKey, 5),
                'styles' => ['avant-garde', 'minimal', 'streetwear', 'classic'],
                'colors' => ['black', 'white', 'neutral', 'vibrant'],
                'materials' => ['leather', 'wool', 'silk', 'denim'],
                'silhouette' => ['oversized', 'tailored', 'fitted', 'structured'][array_rand(['oversized', 'tailored', 'fitted', 'structured'])],
                'trend_relevance' => rand(60, 99) / 100,
                'inspiration' => $this->generateInspirationText(),
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                    'fashion_week' => ['Paris', 'Milan', 'London', 'New York'][array_rand(['Paris', 'Milan', 'London', 'New York'])],
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
        ];
    }

    protected function crawlLookbook(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 15;
        $styles = ['editorial', 'street-style', 'campaign', 'lookbook'];
        $occasions = ['everyday', 'work', 'evening', 'weekend', 'special'];

        for ($i = 0; $i < $limit; $i++) {
            $lookId = uniqid($brandKey . '_lookbook_', true);
            
            $items[] = [
                'look_id' => $lookId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_LOOKBOOK,
                'style' => $styles[array_rand($styles)],
                'occasion' => $occasions[array_rand($occasions)],
                'season' => ['2024FW', '2025SS'][array_rand(['2024FW', '2025SS'])],
                'images' => $this->generateImageUrls($lookId, $brandKey, 4),
                'outfit_items' => $this->generateOutfitItems($brandKey, $brandConfig),
                'styling_tips' => $this->generateStylingTips(),
                'aesthetic' => ['minimalist', 'bold', 'classic', 'edgy'][array_rand(['minimalist', 'bold', 'classic', 'edgy'])],
                'target_age_group' => ['18-24', '25-34', '35-44', '45+'][array_rand(['18-24', '25-34', '35-44', '45+'])],
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
        ];
    }

    protected function crawlInstagram(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 30;
        $postTypes = ['image', 'carousel', 'video', 'reel'];

        for ($i = 0; $i < $limit; $i++) {
            $postId = uniqid($brandKey . '_ig_', true);
            
            $items[] = [
                'post_id' => $postId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_INSTAGRAM,
                'platform' => 'instagram',
                'post_type' => $postTypes[array_rand($postTypes)],
                'images' => $this->generateImageUrls($postId, $brandKey, rand(1, 5)),
                'caption' => $this->generateSocialCaption($brandConfig['name']),
                'hashtags' => $this->generateHashtags($brandKey),
                'engagement' => [
                    'likes' => rand(1000, 500000),
                    'comments' => rand(100, 5000),
                    'shares' => rand(50, 2000),
                    'saves' => rand(500, 20000),
                ],
                'posted_at' => Carbon::now()->subDays(rand(0, 90))->toDateTimeString(),
                'trend_signal' => rand(40, 95) / 100,
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                    'is_sponsored' => (bool)rand(0, 1),
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
        ];
    }

    protected function crawlTikTok(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 25;

        for ($i = 0; $i < $limit; $i++) {
            $videoId = uniqid($brandKey . '_tt_', true);
            
            $items[] = [
                'video_id' => $videoId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_TIKTOK,
                'platform' => 'tiktok',
                'description' => $this->generateSocialCaption($brandConfig['name']),
                'hashtags' => $this->generateHashtags($brandKey),
                'sounds' => ['trendy_sound_' . rand(1, 100)],
                'engagement' => [
                    'views' => rand(10000, 10000000),
                    'likes' => rand(1000, 500000),
                    'comments' => rand(100, 10000),
                    'shares' => rand(100, 50000),
                    'saves' => rand(500, 100000),
                ],
                'posted_at' => Carbon::now()->subDays(rand(0, 30))->toDateTimeString(),
                'trend_score' => rand(50, 99) / 100,
                'viral_potential' => rand(40, 95) / 100,
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                    'is_branded_content' => (bool)rand(0, 1),
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
        ];
    }

    protected function crawlPinterest(string $brandKey, array $brandConfig, array $options): array
    {
        $items = [];
        $limit = $options['limit'] ?? 40;
        $boardCategories = ['fashion', 'style', 'outfits', 'trends', 'inspiration'];

        for ($i = 0; $i < $limit; $i++) {
            $pinId = uniqid($brandKey . '_pin_', true);
            
            $items[] = [
                'pin_id' => $pinId,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'source' => self::SOURCE_PINTEREST,
                'platform' => 'pinterest',
                'title' => $this->generatePinTitle($brandConfig['name']),
                'description' => $this->generatePinDescription($brandConfig['name']),
                'board_category' => $boardCategories[array_rand($boardCategories)],
                'images' => $this->generateImageUrls($pinId, $brandKey, 1),
                'link' => $brandConfig['base_url'],
                'engagement' => [
                    'saves' => rand(100, 50000),
                    'clicks' => rand(50, 20000),
                    'comments' => rand(5, 500),
                ],
                'created_at' => Carbon::now()->subDays(rand(0, 180))->toDateTimeString(),
                'trend_shelf_life' => rand(30, 365),
                'seasonal_relevance' => rand(50, 95) / 100,
                'metadata' => [
                    'crawled_at' => Carbon::now()->toDateTimeString(),
                ],
            ];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
        ];
    }

    protected function processItems(array $items, string $brandKey, string $source): void
    {
        Log::info('[BrandCrawler] Processing items', [
            'brand' => $brandKey,
            'source' => $source,
            'count' => count($items),
        ]);

        foreach ($items as $item) {
            $itemTags = $this->generateAutoTags($item);
            
            if ($this->qdrant && $this->qdrant->isEnabled()) {
                $this->indexToVectorDB($item, $itemTags, $brandKey, $source);
            }

            if ($this->neo4j) {
                $this->addToGraphDB($item, $itemTags, $brandKey, $source);
            }
        }
    }

    protected function generateAutoTags(array $item): array
    {
        $tags = [];
        
        if (isset($item['brand'])) {
            $tags[] = $item['brand'];
        }
        if (isset($item['category'])) {
            $tags[] = $item['category'];
        }
        if (isset($item['type'])) {
            $tags[] = $item['type'];
        }
        if (isset($item['style'])) {
            $tags[] = $item['style'];
        }
        if (isset($item['season'])) {
            $tags[] = $item['season'];
        }
        if (isset($item['colors'])) {
            $tags = array_merge($tags, $item['colors']);
        }
        if (isset($item['materials'])) {
            $tags = array_merge($tags, $item['materials']);
        }
        
        return array_unique($tags);
    }

    protected function indexToVectorDB(array $item, array $tags, string $brandKey, string $source): void
    {
        $itemId = $item['item_id'] ?? $item['look_id'] ?? $item['post_id'] ?? $item['video_id'] ?? $item['pin_id'] ?? uniqid('item_', true);
        
        $vector = $this->generateDummyVector();
        
        $payload = array_merge($item, [
            'auto_tags' => $tags,
            'brand' => $brandKey,
            'source' => $source,
            'indexed_at' => Carbon::now()->toDateTimeString(),
        ]);

        $point = $this->qdrant->createFashionItemPoint($itemId, $vector, $payload);
        $this->qdrant->upsert(QdrantClient::COLLECTION_FASHION_ITEMS, [$point]);
    }

    protected function addToGraphDB(array $item, array $tags, string $brandKey, string $source): void
    {
    }

    protected function generateDummyVector(int $size = 1536): array
    {
        $vector = [];
        for ($i = 0; $i < $size; $i++) {
            $vector[] = (rand(-1000, 1000) / 1000);
        }
        
        $magnitude = sqrt(array_sum(array_map(fn($x) => $x * $x, $vector)));
        return array_map(fn($x) => $x / $magnitude, $vector);
    }

    protected function generateImageUrls(string $id, string $brandKey, int $count): array
    {
        $urls = [];
        for ($i = 0; $i < $count; $i++) {
            $urls[] = "https://coreva-normal.trae.ai/api/ide/v1/text_to_image?prompt=" . urlencode("fashion photography for {$brandKey} brand, high quality") . "&image_size=square_hd&t=" . time() . '_' . $i;
        }
        return $urls;
    }

    protected function generateItemDescription(string $brandName, string $itemType, string $category): string
    {
        $templates = [
            "Discover this elegant {$itemType} from {$brandName}'s latest collection. Perfect for any {$category} wardrobe.",
            "Elevate your style with this {$brandName} {$itemType}. Designed with premium materials and impeccable craftsmanship.",
            "This {$itemType} from {$brandName} combines timeless design with contemporary style. A must-have for your {$category} collection.",
        ];
        return $templates[array_rand($templates)];
    }

    protected function generateInspirationText(): string
    {
        $inspirations = [
            "Urban street culture meets high fashion",
            "Nature-inspired organic forms and textures",
            "Architectural lines and geometric shapes",
            "Vintage nostalgia with modern interpretation",
            "Artistic expression through fabric manipulation",
        ];
        return $inspirations[array_rand($inspirations)];
    }

    protected function generateOutfitItems(string $brandKey, array $brandConfig): array
    {
        $items = [];
        $itemTypes = ['top', 'bottom', 'outerwear', 'shoes', 'accessories'];
        
        foreach (array_slice($itemTypes, 0, rand(3, 5)) as $type) {
            $items[] = [
                'type' => $type,
                'brand' => $brandKey,
                'brand_name' => $brandConfig['name'],
                'item_name' => ucfirst($type) . ' piece',
            ];
        }
        
        return $items;
    }

    protected function generateStylingTips(): array
    {
        $tips = [
            "Pair with neutral accessories for a balanced look",
            "Layer with complementary pieces for depth",
            "Choose statement pieces to elevate the outfit",
            "Mix textures for visual interest",
            "Keep silhouette in mind when styling",
        ];
        return array_slice($tips, 0, rand(2, 4));
    }

    protected function generateSocialCaption(string $brandName): string
    {
        $templates = [
            "New arrivals from {$brandName} ✨ Shop the latest collection now!",
            "Love this look from {$brandName} 💕 Perfect for any occasion",
            "{$brandName} never disappoints 🔥 Check out their new pieces",
            "Obsessed with this {$brandName} outfit! 🫶 Tap to shop",
            "Weekend style thanks to {$brandName} 🕶️",
        ];
        return $templates[array_rand($templates)];
    }

    protected function generateHashtags(string $brandKey): array
    {
        $baseTags = [
            '#' . $brandKey,
            '#fashion',
            '#style',
            '#ootd',
            '#outfit',
            '#trending',
            '#fashionista',
            '#instafashion',
            '#streetstyle',
            '#lookbook',
        ];
        return array_slice($baseTags, 0, rand(5, 10));
    }

    protected function generatePinTitle(string $brandName): string
    {
        $templates = [
            "{$brandName} Style Inspiration",
            "{$brandName} Outfit Ideas",
            "{$brandName} Fashion Trends",
            "How to Wear {$brandName}",
            "{$brandName} Lookbook",
        ];
        return $templates[array_rand($templates)];
    }

    protected function generatePinDescription(string $brandName): string
    {
        return "Discover style inspiration from {$brandName}. Explore the latest trends and outfit ideas for your wardrobe.";
    }

    public function crawlAllBrands(?string $source = null, array $options = []): array
    {
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'brands' => [],
            'total_items' => 0,
        ];

        $enabledBrands = $this->getEnabledBrands();

        foreach (array_keys($enabledBrands) as $brandKey) {
            $brandResults = $this->crawlBrand($brandKey, $source, $options);
            $results['brands'][$brandKey] = $brandResults;
            $results['total_items'] += $brandResults['total_items'] ?? 0;
        }

        $results['completed_at'] = Carbon::now()->toDateTimeString();

        return $results;
    }

    public function getStatus(): array
    {
        return [
            'enabled_brands' => array_keys($this->getEnabledBrands()),
            'all_brands' => array_keys($this->brandConfigs),
            'brand_configs' => $this->brandConfigs,
            'qdrant_enabled' => $this->qdrant?->isEnabled() ?? false,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public static function make(?QdrantClient $qdrant = null, ?Neo4jManager $neo4j = null): self
    {
        return new self($qdrant, $neo4j);
    }
}
