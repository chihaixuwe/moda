<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class QueueMetrics
{
    protected string $prefix = 'ai_queue_metrics';
    protected RuntimeMetrics $runtimeMetrics;
    
    public function __construct(?RuntimeMetrics $runtimeMetrics = null)
    {
        $this->runtimeMetrics = $runtimeMetrics ?? RuntimeMetrics::make();
        Log::info('[QueueMetrics] Initialized');
    }
    
    public function recordJobQueued(string $queue, string $jobType): void
    {
        $this->runtimeMetrics->increment('queue_job_queued', 1, [
            'queue' => $queue,
            'job_type' => $jobType,
        ]);
        
        Cache::increment("{$this->prefix}:{$queue}:pending");
        
        Log::debug('[QueueMetrics] Job queued', [
            'queue' => $queue,
            'job_type' => $jobType,
        ]);
    }
    
    public function recordJobStarted(string $queue, string $jobType, string $jobId): void
    {
        $this->runtimeMetrics->increment('queue_job_started', 1, [
            'queue' => $queue,
            'job_type' => $jobType,
        ]);
        
        Cache::decrement("{$this->prefix}:{$queue}:pending");
        Cache::increment("{$this->prefix}:{$queue}:processing");
        Cache::put("{$this->prefix}:job:{$jobId}:started", Carbon::now()->getTimestamp());
        
        Log::debug('[QueueMetrics] Job started', [
            'queue' => $queue,
            'job_type' => $jobType,
            'job_id' => $jobId,
        ]);
    }
    
    public function recordJobCompleted(string $queue, string $jobType, string $jobId, float $durationMs): void
    {
        $this->runtimeMetrics->record('queue_job_duration', $durationMs, [
            'queue' => $queue,
            'job_type' => $jobType,
        ]);
        
        $this->runtimeMetrics->increment('queue_job_completed', 1, [
            'queue' => $queue,
            'job_type' => $jobType,
        ]);
        
        Cache::decrement("{$this->prefix}:{$queue}:processing");
        Cache::increment("{$this->prefix}:{$queue}:completed");
        Cache::forget("{$this->prefix}:job:{$jobId}:started");
        
        Log::debug('[QueueMetrics] Job completed', [
            'queue' => $queue,
            'job_type' => $jobType,
            'job_id' => $jobId,
            'duration_ms' => $durationMs,
        ]);
    }
    
    public function recordJobFailed(string $queue, string $jobType, string $jobId, string $error): void
    {
        $this->runtimeMetrics->increment('queue_job_failed', 1, [
            'queue' => $queue,
            'job_type' => $jobType,
            'error' => $error,
        ]);
        
        Cache::decrement("{$this->prefix}:{$queue}:processing");
        Cache::increment("{$this->prefix}:{$queue}:failed");
        Cache::forget("{$this->prefix}:job:{$jobId}:started");
        
        Log::error('[QueueMetrics] Job failed', [
            'queue' => $queue,
            'job_type' => $jobType,
            'job_id' => $jobId,
            'error' => $error,
        ]);
    }
    
    public function getQueueStats(string $queue): array
    {
        return [
            'queue' => $queue,
            'pending' => (int)Cache::get("{$this->prefix}:{$queue}:pending", 0),
            'processing' => (int)Cache::get("{$this->prefix}:{$queue}:processing", 0),
            'completed' => (int)Cache::get("{$this->prefix}:{$queue}:completed", 0),
            'failed' => (int)Cache::get("{$this->prefix}:{$queue}:failed", 0),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public function getAllQueueStats(array $queues = ['default', 'ai', 'crawler', 'generation']): array
    {
        $stats = [];
        
        foreach ($queues as $queue) {
            $stats[$queue] = $this->getQueueStats($queue);
        }
        
        return $stats;
    }
    
    public function getJobDuration(string $jobId): ?float
    {
        $started = Cache::get("{$this->prefix}:job:{$jobId}:started");
        
        if (!$started) {
            return null;
        }
        
        return (Carbon::now()->getTimestamp() - $started) * 1000;
    }
    
    public function getDashboard(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'queues' => $this->getAllQueueStats(),
            'aggregates' => [
                'jobs_queued_1h' => $this->runtimeMetrics->getAggregate('queue_job_queued', 60),
                'jobs_completed_1h' => $this->runtimeMetrics->getAggregate('queue_job_completed', 60),
                'jobs_failed_1h' => $this->runtimeMetrics->getAggregate('queue_job_failed', 60),
                'avg_duration_1h' => $this->runtimeMetrics->getAggregate('queue_job_duration', 60),
            ],
        ];
    }
    
    public function resetQueueStats(string $queue): void
    {
        Cache::forget("{$this->prefix}:{$queue}:pending");
        Cache::forget("{$this->prefix}:{$queue}:processing");
        Cache::forget("{$this->prefix}:{$queue}:completed");
        Cache::forget("{$this->prefix}:{$queue}:failed");
        
        Log::info('[QueueMetrics] Queue stats reset', ['queue' => $queue]);
    }
    
    public static function make(?RuntimeMetrics $runtimeMetrics = null): self
    {
        return new self($runtimeMetrics);
    }
}
