<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ModelLatencyTracker
{
    protected string $prefix = 'ai_model_latency';
    protected RuntimeMetrics $runtimeMetrics;
    
    public function __construct(?RuntimeMetrics $runtimeMetrics = null)
    {
        $this->runtimeMetrics = $runtimeMetrics ?? RuntimeMetrics::make();
        Log::info('[ModelLatencyTracker] Initialized');
    }
    
    public function track(string $model, string $operation, callable $callback, array $tags = [])
    {
        $startTime = microtime(true);
        $success = false;
        $error = null;
        
        try {
            $result = $callback();
            $success = true;
            return $result;
        } catch (\Exception $e) {
            $success = false;
            $error = $e->getMessage();
            throw $e;
        } finally {
            $endTime = microtime(true);
            $durationMs = round(($endTime - $startTime) * 1000, 2);
            
            $this->record($model, $operation, $durationMs, $success, $error, $tags);
        }
    }
    
    public function record(
        string $model,
        string $operation,
        float $durationMs,
        bool $success = true,
        ?string $error = null,
        array $tags = []
    ): void {
        $timestamp = Carbon::now()->getTimestamp();
        $key = "{$this->prefix}:{$model}:{$operation}:{$timestamp}";
        
        $data = [
            'model' => $model,
            'operation' => $operation,
            'duration_ms' => $durationMs,
            'success' => $success,
            'error' => $error,
            'tags' => $tags,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        
        Cache::put($key, $data, now()->addDays(7));
        
        $metricName = "model_{$model}_{$operation}";
        $this->runtimeMetrics->record($metricName, $durationMs, $tags);
        
        if (!$success) {
            $this->runtimeMetrics->increment("model_{$model}_errors", 1, $tags);
        }
        
        Log::debug('[ModelLatencyTracker] Latency recorded', $data);
    }
    
    public function getModelStats(string $model, int $minutes = 60): array
    {
        $endTime = Carbon::now();
        $startTime = $endTime->copy()->subMinutes($minutes);
        
        $records = [];
        $currentTime = $startTime->getTimestamp();
        
        while ($currentTime <= $endTime->getTimestamp()) {
            $operations = ['inference', 'embedding', 'chat', 'vision'];
            
            foreach ($operations as $operation) {
                $key = "{$this->prefix}:{$model}:{$operation}:{$currentTime}";
                $data = Cache::get($key);
                
                if ($data) {
                    $records[] = $data;
                }
            }
            
            $currentTime += 60;
        }
        
        if (empty($records)) {
            return [
                'model' => $model,
                'total_calls' => 0,
                'success_rate' => 100,
                'avg_latency_ms' => 0,
                'p50_latency_ms' => 0,
                'p95_latency_ms' => 0,
                'p99_latency_ms' => 0,
            ];
        }
        
        $durations = array_column($records, 'duration_ms');
        $successRecords = array_filter($records, fn($r) => $r['success']);
        
        sort($durations);
        $count = count($durations);
        
        return [
            'model' => $model,
            'total_calls' => $count,
            'success_rate' => $count > 0 ? (count($successRecords) / $count * 100) : 100,
            'avg_latency_ms' => array_sum($durations) / $count,
            'p50_latency_ms' => $durations[floor($count * 0.5)] ?? 0,
            'p95_latency_ms' => $durations[floor($count * 0.95)] ?? end($durations) ?? 0,
            'p99_latency_ms' => $durations[floor($count * 0.99)] ?? end($durations) ?? 0,
        ];
    }
    
    public function getOperationStats(string $model, string $operation, int $minutes = 60): array
    {
        $endTime = Carbon::now();
        $startTime = $endTime->copy()->subMinutes($minutes);
        
        $records = [];
        $currentTime = $startTime->getTimestamp();
        
        while ($currentTime <= $endTime->getTimestamp()) {
            $key = "{$this->prefix}:{$model}:{$operation}:{$currentTime}";
            $data = Cache::get($key);
            
            if ($data) {
                $records[] = $data;
            }
            
            $currentTime += 60;
        }
        
        if (empty($records)) {
            return [
                'model' => $model,
                'operation' => $operation,
                'total_calls' => 0,
                'success_rate' => 100,
                'avg_latency_ms' => 0,
            ];
        }
        
        $durations = array_column($records, 'duration_ms');
        $successRecords = array_filter($records, fn($r) => $r['success']);
        $count = count($records);
        
        return [
            'model' => $model,
            'operation' => $operation,
            'total_calls' => $count,
            'success_rate' => $count > 0 ? (count($successRecords) / $count * 100) : 100,
            'avg_latency_ms' => array_sum($durations) / $count,
        ];
    }
    
    public function getDashboard(array $models = []): array
    {
        $models = $models ?: ['gpt-4', 'llama3.1', 'deepseek-r1', 'nomic-embed-text'];
        $modelStats = [];
        
        foreach ($models as $model) {
            $modelStats[$model] = $this->getModelStats($model, 60);
        }
        
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'models' => $modelStats,
        ];
    }
    
    public static function make(?RuntimeMetrics $runtimeMetrics = null): self
    {
        return new self($runtimeMetrics);
    }
}
