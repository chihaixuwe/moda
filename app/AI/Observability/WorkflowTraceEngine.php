<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WorkflowTraceEngine
{
    protected string $prefix = 'ai_workflow_trace';
    protected int $retentionDays = 30;
    
    public function __construct()
    {
        Log::info('[WorkflowTraceEngine] Initialized');
    }
    
    public function startTrace(string $workflowId, string $workflowName, array $context = []): string
    {
        $traceId = uniqid('trace_', true);
        $timestamp = Carbon::now();
        
        $trace = [
            'trace_id' => $traceId,
            'workflow_id' => $workflowId,
            'workflow_name' => $workflowName,
            'status' => 'running',
            'started_at' => $timestamp->toDateTimeString(),
            'context' => $context,
            'nodes' => [],
            'errors' => [],
        ];
        
        $key = "{$this->prefix}:{$traceId}";
        Cache::put($key, $trace, now()->addDays($this->retentionDays));
        
        Log::info('[WorkflowTraceEngine] Trace started', [
            'trace_id' => $traceId,
            'workflow_id' => $workflowId,
            'workflow_name' => $workflowName,
        ]);
        
        return $traceId;
    }
    
    public function recordNode(string $traceId, string $nodeId, string $nodeName, array $data = []): void
    {
        $key = "{$this->prefix}:{$traceId}";
        $trace = Cache::get($key);
        
        if (!$trace) {
            Log::warning('[WorkflowTraceEngine] Trace not found', ['trace_id' => $traceId]);
            return;
        }
        
        $trace['nodes'][] = array_merge([
            'node_id' => $nodeId,
            'node_name' => $nodeName,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ], $data);
        
        Cache::put($key, $trace, now()->addDays($this->retentionDays));
        
        Log::debug('[WorkflowTraceEngine] Node recorded', [
            'trace_id' => $traceId,
            'node_id' => $nodeId,
            'node_name' => $nodeName,
        ]);
    }
    
    public function recordNodeExecution(
        string $traceId,
        string $nodeId,
        string $nodeName,
        float $durationMs,
        bool $success,
        array $result = [],
        ?string $error = null
    ): void {
        $this->recordNode($traceId, $nodeId, $nodeName, [
            'duration_ms' => $durationMs,
            'success' => $success,
            'result' => $result,
            'error' => $error,
            'type' => 'execution',
        ]);
    }
    
    public function recordError(string $traceId, string $error, array $context = []): void
    {
        $key = "{$this->prefix}:{$traceId}";
        $trace = Cache::get($key);
        
        if (!$trace) {
            Log::warning('[WorkflowTraceEngine] Trace not found for error', ['trace_id' => $traceId]);
            return;
        }
        
        $trace['errors'][] = [
            'error' => $error,
            'context' => $context,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        
        Cache::put($key, $trace, now()->addDays($this->retentionDays));
        
        Log::error('[WorkflowTraceEngine] Error recorded', [
            'trace_id' => $traceId,
            'error' => $error,
        ]);
    }
    
    public function completeTrace(string $traceId, string $status, array $result = []): void
    {
        $key = "{$this->prefix}:{$traceId}";
        $trace = Cache::get($key);
        
        if (!$trace) {
            Log::warning('[WorkflowTraceEngine] Trace not found for completion', ['trace_id' => $traceId]);
            return;
        }
        
        $trace['status'] = $status;
        $trace['completed_at'] = Carbon::now()->toDateTimeString();
        $trace['result'] = $result;
        
        if (isset($trace['started_at'])) {
            $startedAt = Carbon::parse($trace['started_at']);
            $trace['duration_seconds'] = $startedAt->diffInSeconds(Carbon::now());
        }
        
        Cache::put($key, $trace, now()->addDays($this->retentionDays));
        
        Log::info('[WorkflowTraceEngine] Trace completed', [
            'trace_id' => $traceId,
            'status' => $status,
        ]);
    }
    
    public function getTrace(string $traceId): ?array
    {
        $key = "{$this->prefix}:{$traceId}";
        return Cache::get($key);
    }
    
    public function getTraceTimeline(string $traceId): ?array
    {
        $trace = $this->getTrace($traceId);
        
        if (!$trace) {
            return null;
        }
        
        $nodes = $trace['nodes'] ?? [];
        
        usort($nodes, function ($a, $b) {
            return strtotime($a['timestamp']) <=> strtotime($b['timestamp']);
        });
        
        return [
            'trace_id' => $traceId,
            'workflow_id' => $trace['workflow_id'] ?? '',
            'workflow_name' => $trace['workflow_name'] ?? '',
            'status' => $trace['status'] ?? '',
            'started_at' => $trace['started_at'] ?? '',
            'completed_at' => $trace['completed_at'] ?? '',
            'duration_seconds' => $trace['duration_seconds'] ?? 0,
            'timeline' => $nodes,
            'errors' => $trace['errors'] ?? [],
        ];
    }
    
    public function getRecentTraces(int $limit = 50, ?string $workflowId = null): array
    {
        $traces = [];
        $keys = Cache::getStore()->connection()->keys("{$this->prefix}:trace_*");
        
        rsort($keys);
        
        foreach ($keys as $key) {
            if (count($traces) >= $limit) {
                break;
            }
            
            $traceId = str_replace("{$this->prefix}:", '', $key);
            $trace = $this->getTrace($traceId);
            
            if ($trace) {
                if ($workflowId && ($trace['workflow_id'] ?? '') !== $workflowId) {
                    continue;
                }
                
                $traces[] = [
                    'trace_id' => $traceId,
                    'workflow_id' => $trace['workflow_id'] ?? '',
                    'workflow_name' => $trace['workflow_name'] ?? '',
                    'status' => $trace['status'] ?? '',
                    'started_at' => $trace['started_at'] ?? '',
                    'node_count' => count($trace['nodes'] ?? []),
                    'error_count' => count($trace['errors'] ?? []),
                ];
            }
        }
        
        return $traces;
    }
    
    public function getDashboard(?string $workflowId = null): array
    {
        $recentTraces = $this->getRecentTraces(100, $workflowId);
        
        $statusCounts = [
            'running' => 0,
            'completed' => 0,
            'failed' => 0,
            'other' => 0,
        ];
        
        foreach ($recentTraces as $trace) {
            $status = $trace['status'] ?? 'other';
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            } else {
                $statusCounts['other']++;
            }
        }
        
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'recent_traces' => array_slice($recentTraces, 0, 20),
            'status_counts' => $statusCounts,
        ];
    }
    
    public function deleteTrace(string $traceId): void
    {
        $key = "{$this->prefix}:{$traceId}";
        Cache::forget($key);
        
        Log::info('[WorkflowTraceEngine] Trace deleted', ['trace_id' => $traceId]);
    }
    
    public static function make(): self
    {
        return new self();
    }
}
