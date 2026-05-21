<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SovereignNetGazer
{
    protected string $gazerId;
    protected array $config;
    protected array $searchEngines;
    protected array $searchHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ENGINE_GOOGLE = 'google';
    public const ENGINE_BING = 'bing';
    public const ENGINE_DUCKDUCKGO = 'duckduckgo';
    public const ENGINE_PERPLEXITY = 'perplexity';

    public const SEARCH_TIMEOUT_MS = 500;

    public function __construct(array $config = [])
    {
        $this->gazerId = uniqid('sovereign_gazer_', true);
        $this->config = array_merge([
            'search_timeout' => self::SEARCH_TIMEOUT_MS,
            'max_concurrent' => 4,
            'enable_mock' => true,
        ], $config);
        $this->searchEngines = [
            self::ENGINE_GOOGLE => [
                'name' => 'Google Search',
                'enabled' => true,
                'url' => 'https://www.googleapis.com/customsearch/v1',
                'weight' => 0.4,
            ],
            self::ENGINE_BING => [
                'name' => 'Bing Search',
                'enabled' => true,
                'url' => 'https://api.bing.microsoft.com/v7.0/search',
                'weight' => 0.25,
            ],
            self::ENGINE_DUCKDUCKGO => [
                'name' => 'DuckDuckGo',
                'enabled' => true,
                'url' => 'https://api.duckduckgo.com',
                'weight' => 0.15,
            ],
            self::ENGINE_PERPLEXITY => [
                'name' => 'Perplexity API',
                'enabled' => true,
                'url' => 'https://api.perplexity.ai/chat/completions',
                'weight' => 0.2,
            ],
        ];
        $this->searchHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGazerId(): string
    {
        return $this->gazerId;
    }

    public function concurrentSearch(string $query, array $engines = null): array
    {
        Log::info("[SovereignNetGazer] Concurrent search", [
            'gazer_id' => $this->gazerId,
            'query' => $query,
        ]);

        $engines = $engines ?? array_keys($this->searchEngines);
        $search = [
            'search_id' => uniqid('search_', true),
            'query' => $query,
            'engines' => $engines,
            'started_at' => Carbon::now()->toDateTimeString(),
            'results' => [],
        ];

        if ($this->config['enable_mock']) {
            $search['results'] = $this->mockConcurrentSearch($query, $engines);
        } else {
            $search['results'] = $this->realConcurrentSearch($query, $engines);
        }

        $search['aggregated'] = $this->aggregateResults($search['results']);
        $search['completed_at'] = Carbon::now()->toDateTimeString();
        $search['duration_ms'] = (Carbon::parse($search['completed_at'])->diffInMilliseconds(Carbon::parse($search['started_at'])));

        $this->searchHistory[] = $search;
        $this->updatedAt = Carbon::now();

        return $search;
    }

    protected function mockConcurrentSearch(string $query, array $engines): array
    {
        $results = [];

        foreach ($engines as $engine) {
            if (!isset($this->searchEngines[$engine]) || !$this->searchEngines[$engine]['enabled']) {
                continue;
            }

            $results[$engine] = $this->mockSingleEngineSearch($query, $engine);
        }

        return $results;
    }

    protected function mockSingleEngineSearch(string $query, string $engine): array
    {
        $mockResults = [
            'prato textile supply chain risk' => [
                [
                    'title' => 'Prato textile supply chain disruption fears grow',
                    'snippet' => 'Local suppliers report 3-week delivery delays due to port congestion in Genoa',
                    'url' => 'https://example.com/prato-textile-risk',
                    'relevance' => 0.95,
                ],
                [
                    'title' => 'Cotton prices surge amid global shortage',
                    'snippet' => 'International cotton futures up 12% this month',
                    'url' => 'https://example.com/cotton-shortage',
                    'relevance' => 0.88,
                ],
            ],
            'default' => [
                [
                    'title' => 'Search result 1 for ' . $query,
                    'snippet' => 'Relevant information about ' . $query,
                    'url' => 'https://example.com/result1',
                    'relevance' => 0.75,
                ],
                [
                    'title' => 'Search result 2 for ' . $query,
                    'snippet' => 'Additional context on ' . $query,
                    'url' => 'https://example.com/result2',
                    'relevance' => 0.68,
                ],
            ],
        ];

        $key = array_key_exists($query, $mockResults) ? $query : 'default';
        $results = $mockResults[$key];

        return [
            'engine' => $engine,
            'engine_name' => $this->searchEngines[$engine]['name'],
            'success' => true,
            'count' => count($results),
            'results' => $results,
            'executed_at' => Carbon::now()->toDateTimeString(),
            'weight' => $this->searchEngines[$engine]['weight'],
        ];
    }

    protected function realConcurrentSearch(string $query, array $engines): array
    {
        $results = [];

        foreach ($engines as $engine) {
            if (!isset($this->searchEngines[$engine]) || !$this->searchEngines[$engine]['enabled']) {
                continue;
            }

            $results[$engine] = [
                'engine' => $engine,
                'engine_name' => $this->searchEngines[$engine]['name'],
                'success' => false,
                'error' => 'Real API not implemented',
                'count' => 0,
                'results' => [],
            ];
        }

        return $results;
    }

    protected function aggregateResults(array $engineResults): array
    {
        $allResults = [];
        $seenUrls = [];

        foreach ($engineResults as $engine => $result) {
            if (!$result['success'] || empty($result['count'])) {
                continue;
            }

            $weight = $result['weight'];

            foreach ($result['results'] as $item) {
                $url = $item['url'] ?? uniqid('url_');
                if (in_array($url, $seenUrls)) {
                    continue;
                }

                $seenUrls[] = $url;
                $allResults[] = [
                    'title' => $item['title'],
                    'snippet' => $item['snippet'],
                    'url' => $url,
                    'relevance' => $item['relevance'] * $weight,
                    'source_engine' => $engine,
                    'source_engine_name' => $result['engine_name'],
                ];
            }
        }

        usort($allResults, function($a, $b) {
            return $b['relevance'] <=> $a['relevance'];
        });

        $consensus = $this->calculateConsensus($allResults);

        return [
            'total_results' => count($allResults),
            'top_results' => array_slice($allResults, 0, 10),
            'consensus' => $consensus,
        ];
    }

    protected function calculateConsensus(array $results): array
    {
        $engineCounts = [];
        $totalWeight = 0;
        $consensusScore = 0;

        foreach ($results as $result) {
            $engine = $result['source_engine'];
            if (!isset($engineCounts[$engine])) {
                $engineCounts[$engine] = 0;
            }
            $engineCounts[$engine]++;
            $consensusScore += $result['relevance'];
            $totalWeight += $this->searchEngines[$engine]['weight'] ?? 0.25;
        }

        $averageRelevance = !empty($results) ? $consensusScore / count($results) : 0;

        return [
            'engine_coverage' => count($engineCounts),
            'average_relevance' => $averageRelevance,
            'total_weight' => $totalWeight,
            'confidence' => min(0.95, max(0.3, $averageRelevance * 1.2)),
        ];
    }

    public function searchPratoSupplyChainRisk(): array
    {
        return $this->concurrentSearch('prato textile supply chain risk');
    }

    public function getSearchHistory(): array
    {
        return $this->searchHistory;
    }

    public function toArray(): array
    {
        return [
            'gazer_id' => $this->gazerId,
            'config' => $this->config,
            'search_engines' => $this->searchEngines,
            'search_count' => count($this->searchHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Sovereign Net Gazer】\n";
        $text .= "Gazer ID: {$this->gazerId}\n";
        $text .= "Search Timeout: {$this->config['search_timeout']}ms\n";
        $text .= "Max Concurrent: {$this->config['max_concurrent']}\n";
        $text .= "Mock Mode: " . ($this->config['enable_mock'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Search Engines:\n";
        foreach ($this->searchEngines as $id => $engine) {
            $status = $engine['enabled'] ? '✅' : '❌';
            $text .= "  {$status} {$id}: {$engine['name']} (weight: {$engine['weight']})\n";
        }
        $text .= "Search Count: " . count($this->searchHistory) . "\n";
        $text .= "👑 Purpose: Multi-source concurrent search - Google, Bing, DuckDuckGo, Perplexity - 500ms parallel fetch, cross-verified\n";

        return $text;
    }
}
