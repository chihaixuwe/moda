<?php

namespace App\AI\Providers\Ollama;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OllamaModelManager
{
    protected OllamaClient $client;
    protected AIConfigCenter $configCenter;
    
    public const RECOMMENDED_MODELS = [
        'reasoning' => [
            'deepseek-r1',
            'qwen3',
        ],
        'embedding' => [
            'nomic-embed-text',
            'mxbai-embed-large',
        ],
        'vision' => [
            'llava',
            'llava-phi3',
        ],
        'general' => [
            'llama3.1',
            'llama3.2',
            'mistral',
            'qwen2.5',
        ],
    ];
    
    public function __construct(?OllamaClient $client = null, ?AIConfigCenter $configCenter = null)
    {
        $this->client = $client ?? OllamaClient::make($configCenter);
        $this->configCenter = $configCenter ?? AIConfigCenter::make();
        
        Log::info('[OllamaModelManager] Initialized');
    }
    
    public function listLocalModels(): array
    {
        $models = $this->client->listModels();
        
        Log::info('[OllamaModelManager] Local models listed', [
            'count' => count($models),
        ]);
        
        return [
            'success' => true,
            'models' => $models,
            'count' => count($models),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public function pullModel(string $modelName, bool $stream = false): array
    {
        Log::info('[OllamaModelManager] Pulling model', ['model' => $modelName]);
        
        $result = $this->client->pullModel($modelName, $stream);
        
        if ($result['success']) {
            Log::info('[OllamaModelManager] Model pulled successfully', ['model' => $modelName]);
        } else {
            Log::error('[OllamaModelManager] Failed to pull model', [
                'model' => $modelName,
                'error' => $result['error'] ?? 'Unknown error',
            ]);
        }
        
        return $result;
    }
    
    public function removeModel(string $modelName): array
    {
        Log::info('[OllamaModelManager] Removing model', ['model' => $modelName]);
        
        $result = $this->client->deleteModel($modelName);
        
        if ($result['success']) {
            Log::info('[OllamaModelManager] Model removed successfully', ['model' => $modelName]);
        } else {
            Log::error('[OllamaModelManager] Failed to remove model', [
                'model' => $modelName,
                'error' => $result['error'] ?? 'Unknown error',
            ]);
        }
        
        return $result;
    }
    
    public function getModelInfo(string $modelName): ?array
    {
        return $this->client->showModel($modelName);
    }
    
    public function setDefaultModel(string $modelName): array
    {
        Log::info('[OllamaModelManager] Setting default model', ['model' => $modelName]);
        
        try {
            $this->configCenter->setModel(AIConfigCenter::PROVIDER_OLLAMA, $modelName);
            
            return [
                'success' => true,
                'model' => $modelName,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaModelManager] Failed to set default model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function setEmbeddingModel(string $modelName): array
    {
        Log::info('[OllamaModelManager] Setting embedding model', ['model' => $modelName]);
        
        try {
            $this->configCenter->setProvider(AIConfigCenter::PROVIDER_OLLAMA, [
                'embedding_model' => $modelName,
            ]);
            
            return [
                'success' => true,
                'model' => $modelName,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaModelManager] Failed to set embedding model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function setVisionModel(string $modelName): array
    {
        Log::info('[OllamaModelManager] Setting vision model', ['model' => $modelName]);
        
        try {
            $this->configCenter->setProvider(AIConfigCenter::PROVIDER_OLLAMA, [
                'vision_model' => $modelName,
            ]);
            
            return [
                'success' => true,
                'model' => $modelName,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaModelManager] Failed to set vision model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function setReasoningModel(string $modelName): array
    {
        Log::info('[OllamaModelManager] Setting reasoning model', ['model' => $modelName]);
        
        try {
            $this->configCenter->setProvider(AIConfigCenter::PROVIDER_OLLAMA, [
                'reasoning_model' => $modelName,
            ]);
            
            return [
                'success' => true,
                'model' => $modelName,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaModelManager] Failed to set reasoning model', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getRecommendedModels(): array
    {
        return self::RECOMMENDED_MODELS;
    }
    
    public function isModelInstalled(string $modelName): bool
    {
        $localModels = $this->client->listModels();
        
        foreach ($localModels as $model) {
            if (isset($model['name']) && $model['name'] === $modelName) {
                return true;
            }
        }
        
        return false;
    }
    
    public function pullRecommendedModels(array $categories = ['general']): array
    {
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'categories' => $categories,
            'models' => [],
        ];
        
        foreach ($categories as $category) {
            if (!isset(self::RECOMMENDED_MODELS[$category])) {
                continue;
            }
            
            foreach (self::RECOMMENDED_MODELS[$category] as $model) {
                if (!$this->isModelInstalled($model)) {
                    $pullResult = $this->pullModel($model);
                    $results['models'][$model] = $pullResult;
                } else {
                    $results['models'][$model] = [
                        'success' => true,
                        'already_installed' => true,
                    ];
                }
            }
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        return $results;
    }
    
    public function getStatus(): array
    {
        return [
            'client' => $this->client->getStatus(),
            'recommended_models' => self::RECOMMENDED_MODELS,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public static function make(?OllamaClient $client = null, ?AIConfigCenter $configCenter = null): self
    {
        return new self($client, $configCenter);
    }
}
