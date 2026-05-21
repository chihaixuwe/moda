<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TrendRadarIngestor
{
    protected string $radarId;
    protected array $config;
    protected array $trends;
    protected array $fetchHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const TREND_COLOR = 'color';
    public const TREND_FABRIC = 'fabric';
    public const TREND_STYLE = 'style';
    public const TREND_SILHOUETTE = 'silhouette';
    public const TREND_DETAIL = 'detail';

    public const SOURCE_WGSN = 'wgsn';
    public const SOURCE_VOGUE = 'vogue';
    public const SOURCE_PINTEREST = 'pinterest';
    public const SOURCE_INSTAGRAM = 'instagram';
    public const SOURCE_TIKTOK = 'tiktok';

    public function __construct(array $config = [])
    {
        $this->radarId = uniqid('trend_radar_', true);
        $this->config = array_merge([
            'fetch_interval' => 7200,
            'sources' => [
                self::SOURCE_WGSN,
                self::SOURCE_VOGUE,
                self::SOURCE_PINTEREST,
                self::SOURCE_INSTAGRAM,
                self::SOURCE_TIKTOK,
            ],
            'enable_mock' => true,
        ], $config);
        $this->trends = [];
        $this->fetchHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getRadarId(): string
    {
        return $this->radarId;
    }

    public function fetchAllTrends(): array
    {
        Log::info("[TrendRadarIngestor] Fetching all trends", [
            'radar_id' => $this->radarId,
        ]);

        $result = [
            'fetch_id' => uniqid('trend_fetch_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
            'trends' => [],
            'sources' => [],
        ];

        foreach ($this->config['sources'] as $source) {
            $sourceResult = $this->fetchFromSource($source);
            $result['sources'][$source] = $sourceResult;
            $result['trends'] = array_merge($result['trends'], $sourceResult['trends']);
        }

        $result['trends'] = $this->aggregateTrends($result['trends']);
        $result['completed_at'] = Carbon::now()->toDateTimeString();

        $this->trends = $result['trends'];
        $this->fetchHistory[] = $result;
        $this->updatedAt = Carbon::now();

        return $result;
    }

    protected function fetchFromSource(string $source): array
    {
        if ($this->config['enable_mock']) {
            return $this->fetchMockTrends($source);
        }

        return [
            'source' => $source,
            'success' => false,
            'error' => 'Real API not implemented',
            'trends' => [],
        ];
    }

    protected function fetchMockTrends(string $source): array
    {
        $trends = [];

        $colorTrends = [
            'maillard_brown', 'dusty_pink', 'sage_green', 'navy_blue',
            'charcoal_gray', 'cream_white', 'burgundy_red', 'mustard_yellow',
        ];

        $fabricTrends = [
            'heavy_cotton', 'denim', 'corduroy', 'twill', 'canvas',
            'fleece', 'linen', 'knit',
        ];

        $styleTrends = [
            'oversized', 'vintage_workwear', 'streetwear', 'minimalist',
            'athleisure', 'retro_90s', 'utilitarian', 'normcore',
        ];

        $silhouetteTrends = [
            'oversized_silhouette', 'boxy_fit', 'relaxed_fit', 'drop_shoulder',
            'dropped_waist', 'wide_leg', 'straight_fit', 'tailored',
        ];

        $detailTrends = [
            'washed_vintage', 'distressed', 'patched', 'embroidered',
            'printed', 'dye_effect', 'stone_wash', 'garment_dye',
        ];

        $count = mt_rand(3, 8);

        for ($i = 0; $i < $count; $i++) {
            $type = [self::TREND_COLOR, self::TREND_FABRIC, self::TREND_STYLE, self::TREND_SILHOUETTE, self::TREND_DETAIL][array_rand([self::TREND_COLOR, self::TREND_FABRIC, self::TREND_STYLE, self::TREND_SILHOUETTE, self::TREND_DETAIL])];

            $value = match ($type) {
                self::TREND_COLOR => $colorTrends[array_rand($colorTrends)],
                self::TREND_FABRIC => $fabricTrends[array_rand($fabricTrends)],
                self::TREND_STYLE => $styleTrends[array_rand($styleTrends)],
                self::TREND_SILHOUETTE => $silhouetteTrends[array_rand($silhouetteTrends)],
                self::TREND_DETAIL => $detailTrends[array_rand($detailTrends)],
            };

            $trends[] = [
                'trend_id' => uniqid('trend_', true),
                'type' => $type,
                'value' => $value,
                'source' => $source,
                'score' => mt_rand(50, 95) / 100,
                'velocity' => mt_rand(10, 100) / 100,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }

        return [
            'source' => $source,
            'success' => true,
            'trends' => $trends,
            'trend_count' => count($trends),
        ];
    }

    protected function aggregateTrends(array $trends): array
    {
        $aggregated = [];

        foreach ($trends as $trend) {
            $key = $trend['type'] . '_' . $trend['value'];

            if (!isset($aggregated[$key])) {
                $aggregated[$key] = [
                    'trend_id' => $trend['trend_id'],
                    'type' => $trend['type'],
                    'value' => $trend['value'],
                    'sources' => [],
                    'total_score' => 0,
                    'source_count' => 0,
                    'avg_score' => 0,
                    'max_velocity' => 0,
                ];
            }

            $aggregated[$key]['sources'][] = $trend['source'];
            $aggregated[$key]['total_score'] += $trend['score'];
            $aggregated[$key]['source_count']++;
            $aggregated[$key]['max_velocity'] = max(
                $aggregated[$key]['max_velocity'],
                $trend['velocity']
            );
        }

        foreach ($aggregated as &$trend) {
            $trend['avg_score'] = $trend['total_score'] / $trend['source_count'];
            $trend['sources'] = array_unique($trend['sources']);
        }

        usort($aggregated, function($a, $b) {
            return $b['avg_score'] <=> $a['avg_score'];
        });

        return $aggregated;
    }

    public function getTopTrends(string $type = null, int $limit = 10): array
    {
        $trends = $this->trends;

        if ($type) {
            $trends = array_filter($trends, fn($t) => $t['type'] === $type);
        }

        usort($trends, function($a, $b) {
            return $b['avg_score'] <=> $a['avg_score'];
        });

        return array_slice($trends, 0, $limit);
    }

    public function getColorTrends(int $limit = 10): array
    {
        return $this->getTopTrends(self::TREND_COLOR, $limit);
    }

    public function getFabricTrends(int $limit = 10): array
    {
        return $this->getTopTrends(self::TREND_FABRIC, $limit);
    }

    public function getStyleTrends(int $limit = 10): array
    {
        return $this->getTopTrends(self::TREND_STYLE, $limit);
    }

    public function getTrends(): array
    {
        return $this->trends;
    }

    public function getFetchHistory(): array
    {
        return $this->fetchHistory;
    }

    public function toArray(): array
    {
        return [
            'radar_id' => $this->radarId,
            'config' => $this->config,
            'trends_count' => count($this->trends),
            'fetch_history_count' => count($this->fetchHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Trend Radar Ingestor】\n";
        $text .= "Radar ID: {$this->radarId}\n";
        $text .= "Fetch Interval: {$this->config['fetch_interval']}s\n";
        $text .= "Sources: " . implode(', ', $this->config['sources']) . "\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Trends: " . count($this->trends) . "\n";
        
        $topColors = $this->getColorTrends(5);
        if (!empty($topColors)) {
            $text .= "Top Colors:\n";
            foreach ($topColors as $trend) {
                $text .= "  - {$trend['value']}: " . number_format($trend['avg_score'] * 100, 1) . "%\n";
            }
        }
        
        $text .= "👗 Purpose: Fashion trend radar - WGSN, Vogue Runway, Pinterest, Instagram, TikTok - popular colors, fabrics, silhouettes, keywords\n";

        return $text;
    }
}
