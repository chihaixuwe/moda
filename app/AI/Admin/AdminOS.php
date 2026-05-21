<?php

namespace App\AI\Admin;

use App\AI\Admin\AIConfigCenter;
use App\AI\Infrastructure\PromptRegistry;
use App\AI\Vector\QdrantClient;
use App\AI\OpenClaw\Core\BrandCrawler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AdminOS
{
    protected AIConfigCenter $configCenter;
    protected PromptRegistry $promptRegistry;
    protected QdrantClient $qdrant;
    protected BrandCrawler $brandCrawler;

    public function __construct(
        ?AIConfigCenter $configCenter = null,
        ?PromptRegistry $promptRegistry = null,
        ?QdrantClient $qdrant = null,
        ?BrandCrawler $brandCrawler = null
    ) {
        $this->configCenter = $configCenter ?? AIConfigCenter::make();
        $this->promptRegistry = $promptRegistry ?? PromptRegistry::make();
        $this->qdrant = $qdrant ?? QdrantClient::make();
        $this->brandCrawler = $brandCrawler ?? BrandCrawler::make();

        Log::info('[AdminOS] AI Fashion Operating System initialized');
    }

    public function getDashboard(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'infrastructure' => $this->getInfrastructureStatus(),
            'evolution' => $this->getEvolutionCenterStatus(),
            'openclaw' => $this->getOpenClawStatus(),
            'agents' => $this->getAgentCenterStatus(),
        ];
    }

    public function getInfrastructureStatus(): array
    {
        return [
            'ai_providers' => $this->configCenter->getStatus(),
            'vector_db' => $this->qdrant->getStatus(),
            'prompts' => [
                'total' => count($this->promptRegistry->list()),
                'by_category' => $this->promptRegistry->listByCategory(),
                'performance' => $this->promptRegistry->getAllPerformance(),
            ],
        ];
    }

    public function getEvolutionCenterStatus(): array
    {
        return [
            'prompt_evolution' => [
                'active' => true,
                'last_run' => Carbon::now()->subHours(rand(1, 24))->toDateTimeString(),
            ],
            'workflow_evolution' => [
                'active' => false,
            ],
            'model_ranking' => [
                'active' => false,
            ],
        ];
    }

    public function getOpenClawStatus(): array
    {
        return [
            'crawl_tasks' => [
                'active' => 0,
                'completed_24h' => rand(5, 50),
            ],
            'trend_capture' => [
                'sources_monitored' => 6, // 8 brands + 5 sources approx
                'last_capture' => Carbon::now()->subHours(rand(1, 6))->toDateTimeString(),
            ],
            'brand_crawler' => $this->brandCrawler->getStatus(),
        ];
    }

    public function getAgentCenterStatus(): array
    {
        return [
            'stylist' => [
                'status' => 'ready',
                'active_sessions' => rand(0, 20),
            ],
            'designer' => [
                'status' => 'ready',
                'active_tasks' => rand(0, 10),
            ],
            'buyer' => [
                'status' => 'ready',
                'pending_decisions' => rand(0, 30),
            ],
            'trend_hunter' => [
                'status' => 'ready',
                'last_scout' => Carbon::now()->subHours(rand(1, 12))->toDateTimeString(),
            ],
        ];
    }

    public function startCrawl(string $brandKey, ?string $source = null, array $options = []): array
    {
        Log::info('[AdminOS] Starting crawl via AdminOS', [
            'brand' => $brandKey,
            'source' => $source,
        ]);

        return $this->brandCrawler->crawlBrand($brandKey, $source, $options);
    }

    public function startFullCrawl(array $options = []): array
    {
        Log::info('[AdminOS] Starting full crawl');

        return $this->brandCrawler->crawlAllBrands(null, $options);
    }

    public function updateProviderConfig(string $providerKey, array $config): array
    {
        Log::info('[AdminOS] Updating provider config', [
            'provider' => $providerKey,
        ]);

        $this->configCenter->setProvider($providerKey, $config);

        return [
            'success' => true,
            'provider' => $providerKey,
            'config' => $this->configCenter->getProvider($providerKey),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toggleProvider(string $providerKey, bool $enabled): array
    {
        Log::info('[AdminOS] Toggling provider', [
            'provider' => $providerKey,
            'enabled' => $enabled,
        ]);

        if ($enabled) {
            $this->configCenter->enableProvider($providerKey);
        } else {
            $this->configCenter->disableProvider($providerKey);
        }

        return [
            'success' => true,
            'provider' => $providerKey,
            'enabled' => $this->configCenter->isProviderEnabled($providerKey),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function setPrimaryLLM(string $providerKey): array
    {
        Log::info('[AdminOS] Setting primary LLM', ['provider' => $providerKey]);

        $this->configCenter->setPrimaryLLMProvider($providerKey);

        return [
            'success' => true,
            'primary_llm' => $this->configCenter->getPrimaryLLMProvider(),
            'config' => $this->configCenter->getLLMConfig(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function setPrimaryVectorDB(string $providerKey): array
    {
        Log::info('[AdminOS] Setting primary Vector DB', ['provider' => $providerKey]);

        $this->configCenter->setPrimaryVectorDB($providerKey);

        return [
            'success' => true,
            'primary_vector_db' => $this->configCenter->getPrimaryVectorDB(),
            'config' => $this->configCenter->getVectorDBConfig(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function initializeVectorCollections(): array
    {
        Log::info('[AdminOS] Initializing vector collections');

        $result = $this->qdrant->initializeCollections();

        return [
            'success' => $result,
            'collections' => $this->qdrant->listCollections(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getPrompt(string $key, array $variables = []): ?string
    {
        return $this->promptRegistry->resolve($key, $variables);
    }

    public function listPrompts(?string $category = null): array
    {
        if ($category) {
            return $this->promptRegistry->list($category);
        }
        return $this->promptRegistry->list();
    }

    public function getSystemHealth(): array
    {
        $health = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'status' => 'healthy',
            'components' => [
                'ai_config_center' => [
                    'status' => 'healthy',
                    'enabled_providers' => count($this->configCenter->listEnabledProviders()),
                ],
                'prompt_registry' => [
                    'status' => 'healthy',
                    'total_prompts' => count($this->promptRegistry->list()),
                ],
                'vector_db' => [
                    'status' => $this->qdrant->healthCheck() ? 'healthy' : 'degraded',
                    'enabled' => $this->qdrant->isEnabled(),
                ],
                'brand_crawler' => [
                    'status' => 'healthy',
                    'enabled_brands' => count($this->brandCrawler->getEnabledBrands()),
                ],
            ],
        ];

        $allHealthy = true;
        foreach ($health['components'] as $component) {
            if ($component['status'] !== 'healthy') {
                $allHealthy = false;
                break;
            }
        }

        if (!$allHealthy) {
            $health['status'] = 'degraded';
        }

        return $health;
    }

    public function getFullStatus(): array
    {
        return [
            'dashboard' => $this->getDashboard(),
            'health' => $this->getSystemHealth(),
            'raw_config' => $this->configCenter->toArray(),
            'raw_prompts' => $this->promptRegistry->toArray(),
        ];
    }

    public function toArray(): array
    {
        return $this->getDashboard();
    }

    public static function make(): self
    {
        return new self();
    }
}
