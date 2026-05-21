<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class RuntimeMetrics
{
    protected string $prefix = 'ai_runtime_metrics';
    protected int $retentionMinutes = 1440;
    
    public function __construct()
    {
        Log::info('[RuntimeMetrics] Initialized');
    }
    
    public function record(string $metricName, float $value, array $tags = []): void
    {
        $timestamp = Carbon::now()->getTimestamp();
        $key = "{$this->prefix}:{$metricName}:{$timestamp}";
        
        $data = [
            'name' => $metricName,
            'value' => $value,
            'tags' => $tags,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        
        Cache::put($key, $data, now()->addMinutes($this->retentionMinutes));
        
        Log::debug('[RuntimeMetrics] Metric recorded', $data);
    }
    
    public function increment(string $metricName, int $count = 1, array $tags = []): void
    {
        $this->record($metricName, $count, $tags);
    }
    
    public function timing(string $metricName, callable $callback, array $tags = [])
    {
        $startTime = microtime(true);
        
        try {
            $result = $callback();
            $endTime = microtime(true);
            $durationMs = round(($endTime - $startTime) * 1000, 2);
            
            $this->record("{$metricName}_duration", $durationMs, $tags);
            $this->increment("{$metricName}_count", 1, $tags);
            
            return $result;
        } catch (\Exception $e) {
            $endTime = microtime(true);
            $durationMs = round(($endTime - $startTime) * 1000, 2);
            
            $this->record("{$metricName}_duration", $durationMs, array_merge($tags, ['error' => true]));
            $this->increment("{$metricName}_error", 1, $tags);
            
            throw $e;
        }
    }
    
    public function getMetrics(string $metricName, int $minutes = 60): array
    {
        $endTime = Carbon::now();
        $startTime = $endTime->copy()->subMinutes($minutes);
        
        $metrics = [];
        $currentTime = $startTime->getTimestamp();
        
        while ($currentTime <= $endTime->getTimestamp()) {
            $key = "{$this->prefix}:{$metricName}:{$currentTime}";
            $data = Cache::get($key);
            
            if ($data) {
                $metrics[] = $data;
            }
            
            $currentTime += 60;
        }
        
        return $metrics;
    }
    
    public function getAggregate(string $metricName, int $minutes = 60): array
    {
        $metrics = $this->getMetrics($metricName, $minutes);
        
        if (empty($metrics)) {
            return [
                'count' => 0,
                'sum' => 0,
                'avg' => 0,
                'min' => 0,
                'max' => 0,
            ];
        }
        
        $values = array_column($metrics, 'value');
        
        return [
            'count' => count($values),
            'sum' => array_sum($values),
            'avg' => array_sum($values) / count($values),
            'min' => min($values),
            'max' => max($values),
        ];
    }
    
    public function getDashboard(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'runtime' => [
                'requests_total' => $this->getAggregate('runtime_requests', 60),
                'requests_per_second' => $this->getAggregate('runtime_rps', 1),
                'memory_usage' => $this->getAggregate('runtime_memory', 5),
                'cpu_usage' => $this->getAggregate('runtime_cpu', 5),
            ],
        ];
    }
    
    public static function make(): self
    {
        return new self();
    }
}
