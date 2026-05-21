<?php

namespace App\AI\Admin;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AIConfigCenter
{
    public const PROVIDER_OPENAI = 'openai';
    public const PROVIDER_OLLAMA = 'ollama';
    public const PROVIDER_DEEPSEEK = 'deepseek';
    public const PROVIDER_CLAUDE = 'claude';
    public const PROVIDER_FLUX = 'flux';
    public const PROVIDER_SDXL = 'sdxl';
    public const PROVIDER_TRIPO = 'tripo';
    public const PROVIDER_LUMA = 'luma';
    public const PROVIDER_NEO4J = 'neo4j';
    public const PROVIDER_REDIS = 'redis';
    public const PROVIDER_QDRANT = 'qdrant';
    public const PROVIDER_WEAVIATE = 'weaviate';
    public const PROVIDER_MILVUS = 'milvus';
    public const PROVIDER_MINIO = 'minio';
    public const PROVIDER_S3 = 's3';

    protected array $providers = [];
    protected array $enabledProviders = [];
    protected array $models = [];
    protected ?string $primaryLLMProvider = null;
    protected ?string $primaryImageProvider = null;
    protected ?string $primaryVectorDB = null;
    protected ?string $primaryGraphDB = null;

    public function __construct()
    {
        $this->initializeDefaultProviders();
    }

    protected function initializeDefaultProviders(): void
    {
        $this->providers = [
            self::PROVIDER_OPENAI => [
                'name' => 'OpenAI',
                'type' => 'llm',
                'enabled' => false,
                'api_key' => env('OPENAI_API_KEY', ''),
                'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
                'default_model' => 'gpt-4o',
                'models' => ['gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo'],
            ],
            self::PROVIDER_OLLAMA => [
                'name' => 'Ollama',
                'type' => 'llm',
                'enabled' => true,
                'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
                'default_model' => 'llama3.1',
                'models' => ['llama3.1', 'llama3', 'mistral', 'codellama'],
            ],
            self::PROVIDER_DEEPSEEK => [
                'name' => 'DeepSeek',
                'type' => 'llm',
                'enabled' => false,
                'api_key' => env('DEEPSEEK_API_KEY', ''),
                'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com/v1'),
                'default_model' => 'deepseek-chat',
                'models' => ['deepseek-chat', 'deepseek-coder'],
            ],
            self::PROVIDER_CLAUDE => [
                'name' => 'Claude',
                'type' => 'llm',
                'enabled' => false,
                'api_key' => env('CLAUDE_API_KEY', ''),
                'base_url' => env('CLAUDE_BASE_URL', 'https://api.anthropic.com/v1'),
                'default_model' => 'claude-3-opus',
                'models' => ['claude-3-opus', 'claude-3-sonnet', 'claude-3-haiku'],
            ],
            self::PROVIDER_FLUX => [
                'name' => 'Flux',
                'type' => 'image',
                'enabled' => false,
                'api_key' => env('FLUX_API_KEY', ''),
                'base_url' => env('FLUX_BASE_URL', ''),
                'default_model' => 'flux-pro',
                'models' => ['flux-pro', 'flux-dev', 'flux-schnell'],
            ],
            self::PROVIDER_SDXL => [
                'name' => 'SDXL',
                'type' => 'image',
                'enabled' => false,
                'base_url' => env('SDXL_BASE_URL', 'http://localhost:7860'),
                'default_model' => 'sdxl-turbo',
                'models' => ['sdxl-turbo', 'sdxl-base', 'realistic-vision'],
            ],
            self::PROVIDER_TRIPO => [
                'name' => 'Tripo3D',
                'type' => '3d',
                'enabled' => false,
                'api_key' => env('TRIPO_API_KEY', ''),
                'base_url' => env('TRIPO_BASE_URL', 'https://api.tripo3d.ai'),
                'default_model' => 'tripo-v2',
                'models' => ['tripo-v2', 'tripo-v1'],
            ],
            self::PROVIDER_LUMA => [
                'name' => 'Luma Labs',
                'type' => '3d',
                'enabled' => false,
                'api_key' => env('LUMA_API_KEY', ''),
                'base_url' => env('LUMA_BASE_URL', 'https://api.lumalabs.ai'),
                'default_model' => 'dream-machine',
                'models' => ['dream-machine', 'genie'],
            ],
            self::PROVIDER_NEO4J => [
                'name' => 'Neo4j',
                'type' => 'graph',
                'enabled' => false,
                'uri' => env('NEO4J_URI', 'bolt://localhost:7687'),
                'username' => env('NEO4J_USERNAME', 'neo4j'),
                'password' => env('NEO4J_PASSWORD', ''),
                'database' => env('NEO4J_DATABASE', 'neo4j'),
            ],
            self::PROVIDER_REDIS => [
                'name' => 'Redis',
                'type' => 'cache_queue',
                'enabled' => true,
                'host' => env('REDIS_HOST', 'localhost'),
                'port' => env('REDIS_PORT', 6379),
                'password' => env('REDIS_PASSWORD', ''),
                'database' => env('REDIS_DB', 0),
            ],
            self::PROVIDER_QDRANT => [
                'name' => 'Qdrant',
                'type' => 'vector',
                'enabled' => true,
                'host' => env('QDRANT_HOST', 'localhost'),
                'port' => env('QDRANT_PORT', 6333),
                'api_key' => env('QDRANT_API_KEY', ''),
                'preferred' => true,
            ],
            self::PROVIDER_WEAVIATE => [
                'name' => 'Weaviate',
                'type' => 'vector',
                'enabled' => false,
                'host' => env('WEAVIATE_HOST', 'localhost'),
                'port' => env('WEAVIATE_PORT', 8080),
                'api_key' => env('WEAVIATE_API_KEY', ''),
            ],
            self::PROVIDER_MILVUS => [
                'name' => 'Milvus',
                'type' => 'vector',
                'enabled' => false,
                'host' => env('MILVUS_HOST', 'localhost'),
                'port' => env('MILVUS_PORT', 19530),
                'api_key' => env('MILVUS_API_KEY', ''),
            ],
            self::PROVIDER_MINIO => [
                'name' => 'MinIO',
                'type' => 'storage',
                'enabled' => false,
                'endpoint' => env('MINIO_ENDPOINT', 'http://localhost:9000'),
                'access_key' => env('MINIO_ACCESS_KEY', ''),
                'secret_key' => env('MINIO_SECRET_KEY', ''),
                'bucket' => env('MINIO_BUCKET', 'fashion-assets'),
            ],
            self::PROVIDER_S3 => [
                'name' => 'AWS S3',
                'type' => 'storage',
                'enabled' => false,
                'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
                'access_key' => env('AWS_ACCESS_KEY_ID', ''),
                'secret_key' => env('AWS_SECRET_ACCESS_KEY', ''),
                'bucket' => env('AWS_S3_BUCKET', ''),
            ],
        ];

        foreach ($this->providers as $key => $provider) {
            if ($provider['enabled']) {
                $this->enabledProviders[] = $key;
            }
        }

        $this->primaryLLMProvider = self::PROVIDER_OLLAMA;
        $this->primaryVectorDB = self::PROVIDER_QDRANT;
        $this->primaryGraphDB = self::PROVIDER_NEO4J;
        $this->primaryImageProvider = self::PROVIDER_FLUX;
    }

    public function getProvider(string $providerKey): ?array
    {
        return $this->providers[$providerKey] ?? null;
    }

    public function setProvider(string $providerKey, array $config): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        $this->providers[$providerKey] = array_merge($this->providers[$providerKey], $config);

        if (isset($config['enabled']) && $config['enabled']) {
            if (!in_array($providerKey, $this->enabledProviders)) {
                $this->enabledProviders[] = $providerKey;
            }
        } elseif (isset($config['enabled']) && !$config['enabled']) {
            $this->enabledProviders = array_filter($this->enabledProviders, fn($p) => $p !== $providerKey);
        }

        Log::info('[AIConfigCenter] Provider updated', [
            'provider' => $providerKey,
            'config' => $config,
        ]);
    }

    public function getModel(string $providerKey, ?string $modelKey = null): string
    {
        $provider = $this->getProvider($providerKey);
        if (!$provider) {
            throw new \InvalidArgumentException("Provider {$providerKey} not found");
        }

        if ($modelKey !== null) {
            if (in_array($modelKey, $provider['models'] ?? [])) {
                return $modelKey;
            }
            throw new \InvalidArgumentException("Model {$modelKey} not found for provider {$providerKey}");
        }

        return $provider['default_model'] ?? '';
    }

    public function setModel(string $providerKey, string $modelKey): void
    {
        $provider = $this->getProvider($providerKey);
        if (!$provider) {
            throw new \InvalidArgumentException("Provider {$providerKey} not found");
        }

        if (!in_array($modelKey, $provider['models'] ?? [])) {
            throw new \InvalidArgumentException("Model {$modelKey} not available for provider {$providerKey}");
        }

        $this->providers[$providerKey]['default_model'] = $modelKey;

        Log::info('[AIConfigCenter] Default model updated', [
            'provider' => $providerKey,
            'model' => $modelKey,
        ]);
    }

    public function enableProvider(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        $this->providers[$providerKey]['enabled'] = true;
        
        if (!in_array($providerKey, $this->enabledProviders)) {
            $this->enabledProviders[] = $providerKey;
        }

        Log::info('[AIConfigCenter] Provider enabled', ['provider' => $providerKey]);
    }

    public function disableProvider(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        $this->providers[$providerKey]['enabled'] = false;
        $this->enabledProviders = array_filter($this->enabledProviders, fn($p) => $p !== $providerKey);

        Log::info('[AIConfigCenter] Provider disabled', ['provider' => $providerKey]);
    }

    public function isProviderEnabled(string $providerKey): bool
    {
        return isset($this->providers[$providerKey]) && $this->providers[$providerKey]['enabled'];
    }

    public function listProviders(?string $type = null): array
    {
        if ($type === null) {
            return $this->providers;
        }

        return array_filter($this->providers, fn($p) => $p['type'] === $type);
    }

    public function listEnabledProviders(?string $type = null): array
    {
        $providers = $this->listProviders($type);
        return array_filter($providers, fn($p) => $p['enabled']);
    }

    public function getPrimaryLLMProvider(): ?string
    {
        return $this->primaryLLMProvider;
    }

    public function setPrimaryLLMProvider(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        if ($this->providers[$providerKey]['type'] !== 'llm') {
            throw new \InvalidArgumentException("Provider {$providerKey} is not an LLM provider");
        }

        $this->primaryLLMProvider = $providerKey;
        Log::info('[AIConfigCenter] Primary LLM provider set', ['provider' => $providerKey]);
    }

    public function getPrimaryImageProvider(): ?string
    {
        return $this->primaryImageProvider;
    }

    public function setPrimaryImageProvider(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        if ($this->providers[$providerKey]['type'] !== 'image') {
            throw new \InvalidArgumentException("Provider {$providerKey} is not an image provider");
        }

        $this->primaryImageProvider = $providerKey;
        Log::info('[AIConfigCenter] Primary image provider set', ['provider' => $providerKey]);
    }

    public function getPrimaryVectorDB(): ?string
    {
        return $this->primaryVectorDB;
    }

    public function setPrimaryVectorDB(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        if ($this->providers[$providerKey]['type'] !== 'vector') {
            throw new \InvalidArgumentException("Provider {$providerKey} is not a vector DB provider");
        }

        $this->primaryVectorDB = $providerKey;
        Log::info('[AIConfigCenter] Primary vector DB set', ['provider' => $providerKey]);
    }

    public function getPrimaryGraphDB(): ?string
    {
        return $this->primaryGraphDB;
    }

    public function setPrimaryGraphDB(string $providerKey): void
    {
        if (!isset($this->providers[$providerKey])) {
            throw new \InvalidArgumentException("Provider {$providerKey} does not exist");
        }

        if ($this->providers[$providerKey]['type'] !== 'graph') {
            throw new \InvalidArgumentException("Provider {$providerKey} is not a graph DB provider");
        }

        $this->primaryGraphDB = $providerKey;
        Log::info('[AIConfigCenter] Primary graph DB set', ['provider' => $providerKey]);
    }

    public function getLLMConfig(): ?array
    {
        if (!$this->primaryLLMProvider) {
            return null;
        }

        $provider = $this->getProvider($this->primaryLLMProvider);
        if (!$provider || !$provider['enabled']) {
            return null;
        }

        return [
            'provider' => $this->primaryLLMProvider,
            'config' => $provider,
            'model' => $provider['default_model'],
        ];
    }

    public function getVectorDBConfig(): ?array
    {
        if (!$this->primaryVectorDB) {
            return null;
        }

        $provider = $this->getProvider($this->primaryVectorDB);
        if (!$provider || !$provider['enabled']) {
            return null;
        }

        return [
            'provider' => $this->primaryVectorDB,
            'config' => $provider,
        ];
    }

    public function getGraphDBConfig(): ?array
    {
        if (!$this->primaryGraphDB) {
            return null;
        }

        $provider = $this->getProvider($this->primaryGraphDB);
        if (!$provider || !$provider['enabled']) {
            return null;
        }

        return [
            'provider' => $this->primaryGraphDB,
            'config' => $provider,
        ];
    }

    public function getImageConfig(): ?array
    {
        if (!$this->primaryImageProvider) {
            return null;
        }

        $provider = $this->getProvider($this->primaryImageProvider);
        if (!$provider || !$provider['enabled']) {
            return null;
        }

        return [
            'provider' => $this->primaryImageProvider,
            'config' => $provider,
            'model' => $provider['default_model'],
        ];
    }

    public function getStatus(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'providers' => [
                'total' => count($this->providers),
                'enabled' => count($this->enabledProviders),
                'by_type' => [
                    'llm' => count($this->listEnabledProviders('llm')),
                    'image' => count($this->listEnabledProviders('image')),
                    '3d' => count($this->listEnabledProviders('3d')),
                    'vector' => count($this->listEnabledProviders('vector')),
                    'graph' => count($this->listEnabledProviders('graph')),
                    'storage' => count($this->listEnabledProviders('storage')),
                    'cache_queue' => count($this->listEnabledProviders('cache_queue')),
                ],
            ],
            'primary' => [
                'llm' => $this->primaryLLMProvider,
                'image' => $this->primaryImageProvider,
                'vector_db' => $this->primaryVectorDB,
                'graph_db' => $this->primaryGraphDB,
            ],
        ];
    }

    public function toArray(): array
    {
        return [
            'providers' => $this->providers,
            'enabled_providers' => $this->enabledProviders,
            'primary' => [
                'llm_provider' => $this->primaryLLMProvider,
                'image_provider' => $this->primaryImageProvider,
                'vector_db' => $this->primaryVectorDB,
                'graph_db' => $this->primaryGraphDB,
            ],
        ];
    }

    public static function make(): self
    {
        return new self();
    }
}
