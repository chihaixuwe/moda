<?php

namespace App\AI\Providers\Ollama;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OllamaClient
{
    protected string $baseUrl;
    protected ?AIConfigCenter $configCenter;
    protected bool $enabled;
    protected int $timeout = 300;
    
    public function __construct(?AIConfigCenter $configCenter = null)
    {
        $this->configCenter = $configCenter ?? AIConfigCenter::make();
        $ollamaConfig = $this->configCenter->getProvider(AIConfigCenter::PROVIDER_OLLAMA);
        
        $this->enabled = $ollamaConfig['enabled'] ?? false;
        $this->baseUrl = rtrim($ollamaConfig['base_url'] ?? 'http://localhost:11434', '/');
        
        Log::info('[OllamaClient] Initialized', [
            'enabled' => $this->enabled,
            'base_url' => $this->baseUrl,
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
            $response = Http::timeout(5)->get("{$this->baseUrl}/api/tags");
            return $response->successful();
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Health check failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function listModels(): array
    {
        if (!$this->enabled) {
            return [];
        }
        
        try {
            $response = Http::timeout(30)->get("{$this->baseUrl}/api/tags");
            
            if ($response->successful()) {
                $data = $response->json();
                return $data['models'] ?? [];
            }
            
            Log::error('[OllamaClient] Failed to list models', [
                'response' => $response->body(),
            ]);
            return [];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error listing models', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }
    
    public function pullModel(string $modelName, bool $stream = false): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Ollama is disabled'];
        }
        
        try {
            Log::info('[OllamaClient] Pulling model', ['model' => $modelName]);
            
            $response = Http::timeout(600)->post("{$this->baseUrl}/api/pull", [
                'name' => $modelName,
                'stream' => $stream,
            ]);
            
            if ($response->successful()) {
                Log::info('[OllamaClient] Model pulled successfully', ['model' => $modelName]);
                return [
                    'success' => true,
                    'model' => $modelName,
                    'response' => $response->json(),
                ];
            }
            
            Log::error('[OllamaClient] Failed to pull model', [
                'model' => $modelName,
                'response' => $response->body(),
            ]);
            return [
                'success' => false,
                'error' => $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error pulling model', [
                'model' => $modelName,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function deleteModel(string $modelName): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Ollama is disabled'];
        }
        
        try {
            Log::info('[OllamaClient] Deleting model', ['model' => $modelName]);
            
            $response = Http::timeout(30)->delete("{$this->baseUrl}/api/delete", [
                'name' => $modelName,
            ]);
            
            if ($response->successful()) {
                Log::info('[OllamaClient] Model deleted successfully', ['model' => $modelName]);
                return [
                    'success' => true,
                    'model' => $modelName,
                ];
            }
            
            Log::error('[OllamaClient] Failed to delete model', [
                'model' => $modelName,
                'response' => $response->body(),
            ]);
            return [
                'success' => false,
                'error' => $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error deleting model', [
                'model' => $modelName,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function showModel(string $modelName): ?array
    {
        if (!$this->enabled) {
            return null;
        }
        
        try {
            $response = Http::timeout(30)->post("{$this->baseUrl}/api/show", [
                'name' => $modelName,
            ]);
            
            if ($response->successful()) {
                return $response->json();
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error showing model', [
                'model' => $modelName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    public function generate(
        string $model,
        string $prompt,
        array $options = [],
        bool $stream = false
    ): array {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Ollama is disabled'];
        }
        
        try {
            $payload = array_merge([
                'model' => $model,
                'prompt' => $prompt,
                'stream' => $stream,
            ], $options);
            
            $startTime = microtime(true);
            
            $response = Http::timeout($this->timeout)->post(
                "{$this->baseUrl}/api/generate",
                $payload
            );
            
            $endTime = microtime(true);
            
            if ($response->successful()) {
                $data = $response->json();
                
                Log::info('[OllamaClient] Generation completed', [
                    'model' => $model,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ]);
                
                return [
                    'success' => true,
                    'model' => $model,
                    'response' => $data,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ];
            }
            
            Log::error('[OllamaClient] Generation failed', [
                'model' => $model,
                'response' => $response->body(),
            ]);
            return [
                'success' => false,
                'error' => $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error generating', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function chat(
        string $model,
        array $messages,
        array $options = [],
        bool $stream = false
    ): array {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Ollama is disabled'];
        }
        
        try {
            $payload = array_merge([
                'model' => $model,
                'messages' => $messages,
                'stream' => $stream,
            ], $options);
            
            $startTime = microtime(true);
            
            $response = Http::timeout($this->timeout)->post(
                "{$this->baseUrl}/api/chat",
                $payload
            );
            
            $endTime = microtime(true);
            
            if ($response->successful()) {
                $data = $response->json();
                
                Log::info('[OllamaClient] Chat completed', [
                    'model' => $model,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ]);
                
                return [
                    'success' => true,
                    'model' => $model,
                    'response' => $data,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ];
            }
            
            Log::error('[OllamaClient] Chat failed', [
                'model' => $model,
                'response' => $response->body(),
            ]);
            return [
                'success' => false,
                'error' => $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error chatting', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function embeddings(string $model, string $prompt, array $options = []): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Ollama is disabled'];
        }
        
        try {
            $payload = array_merge([
                'model' => $model,
                'prompt' => $prompt,
            ], $options);
            
            $startTime = microtime(true);
            
            $response = Http::timeout($this->timeout)->post(
                "{$this->baseUrl}/api/embeddings",
                $payload
            );
            
            $endTime = microtime(true);
            
            if ($response->successful()) {
                $data = $response->json();
                
                Log::debug('[OllamaClient] Embeddings generated', [
                    'model' => $model,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ]);
                
                return [
                    'success' => true,
                    'model' => $model,
                    'embedding' => $data['embedding'] ?? [],
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                ];
            }
            
            Log::error('[OllamaClient] Embeddings failed', [
                'model' => $model,
                'response' => $response->body(),
            ]);
            return [
                'success' => false,
                'error' => $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error('[OllamaClient] Error generating embeddings', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getStatus(): array
    {
        return [
            'enabled' => $this->enabled,
            'base_url' => $this->baseUrl,
            'health' => $this->healthCheck(),
            'models' => $this->listModels(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public static function make(?AIConfigCenter $configCenter = null): self
    {
        return new self($configCenter);
    }
}
