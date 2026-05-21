<?php

namespace App\AI\Observability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AgentHealthMonitor
{
    public const STATUS_HEALTHY = 'healthy';
    public const STATUS_DEGRADED = 'degraded';
    public const STATUS_UNHEALTHY = 'unhealthy';
    public const STATUS_OFFLINE = 'offline';
    
    protected string $prefix = 'ai_agent_health';
    protected int $heartbeatTtlSeconds = 60;
    
    public function __construct()
    {
        Log::info('[AgentHealthMonitor] Initialized');
    }
    
    public function registerAgent(string $agentId, string $agentType, array $metadata = []): void
    {
        $key = "{$this->prefix}:agent:{$agentId}";
        
        $data = array_merge([
            'agent_id' => $agentId,
            'agent_type' => $agentType,
            'status' => self::STATUS_HEALTHY,
            'registered_at' => Carbon::now()->toDateTimeString(),
            'last_heartbeat' => Carbon::now()->toDateTimeString(),
            'metadata' => $metadata,
        ], $metadata);
        
        Cache::put($key, $data, now()->addDays(30));
        
        Log::info('[AgentHealthMonitor] Agent registered', [
            'agent_id' => $agentId,
            'agent_type' => $agentType,
        ]);
    }
    
    public function heartbeat(string $agentId, array $metrics = []): void
    {
        $key = "{$this->prefix}:agent:{$agentId}";
        $agent = Cache::get($key);
        
        if (!$agent) {
            Log::warning('[AgentHealthMonitor] Agent not found for heartbeat', ['agent_id' => $agentId]);
            return;
        }
        
        $agent['last_heartbeat'] = Carbon::now()->toDateTimeString();
        $agent['last_metrics'] = $metrics;
        $agent['status'] = $this->determineStatus($agent, $metrics);
        
        Cache::put($key, $agent, now()->addDays(30));
        
        $heartbeatKey = "{$this->prefix}:heartbeat:{$agentId}";
        Cache::put($heartbeatKey, Carbon::now()->getTimestamp(), $this->heartbeatTtlSeconds);
        
        Log::debug('[AgentHealthMonitor] Heartbeat received', [
            'agent_id' => $agentId,
            'status' => $agent['status'],
        ]);
    }
    
    public function recordError(string $agentId, string $error, array $context = []): void
    {
        $key = "{$this->prefix}:agent:{$agentId}";
        $agent = Cache::get($key);
        
        if (!$agent) {
            return;
        }
        
        $agent['last_error'] = [
            'message' => $error,
            'context' => $context,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        
        $agent['error_count'] = ($agent['error_count'] ?? 0) + 1;
        $agent['status'] = self::STATUS_DEGRADED;
        
        Cache::put($key, $agent, now()->addDays(30));
        
        Log::error('[AgentHealthMonitor] Agent error recorded', [
            'agent_id' => $agentId,
            'error' => $error,
        ]);
    }
    
    public function getAgentStatus(string $agentId): ?array
    {
        $key = "{$this->prefix}:agent:{$agentId}";
        $agent = Cache::get($key);
        
        if (!$agent) {
            return null;
        }
        
        $heartbeatKey = "{$this->prefix}:heartbeat:{$agentId}";
        $hasRecentHeartbeat = Cache::has($heartbeatKey);
        
        if (!$hasRecentHeartbeat && $agent['status'] !== self::STATUS_OFFLINE) {
            $agent['status'] = self::STATUS_OFFLINE;
            Cache::put($key, $agent, now()->addDays(30));
        }
        
        return $agent;
    }
    
    public function getAllAgentsStatus(): array
    {
        $agents = [];
        $keys = Cache::getStore()->connection()->keys("{$this->prefix}:agent:*");
        
        foreach ($keys as $key) {
            $agentId = str_replace("{$this->prefix}:agent:", '', $key);
            $status = $this->getAgentStatus($agentId);
            
            if ($status) {
                $agents[] = $status;
            }
        }
        
        return $agents;
    }
    
    public function getAgentsByStatus(string $status): array
    {
        $allAgents = $this->getAllAgentsStatus();
        
        return array_filter($allAgents, function ($agent) use ($status) {
            return ($agent['status'] ?? '') === $status;
        });
    }
    
    public function getAgentsByType(string $agentType): array
    {
        $allAgents = $this->getAllAgentsStatus();
        
        return array_filter($allAgents, function ($agent) use ($agentType) {
            return ($agent['agent_type'] ?? '') === $agentType;
        });
    }
    
    protected function determineStatus(array $agent, array $metrics): string
    {
        $errorRate = $metrics['error_rate'] ?? 0;
        $latency = $metrics['avg_latency_ms'] ?? 0;
        
        if ($errorRate > 0.5) {
            return self::STATUS_UNHEALTHY;
        }
        
        if ($errorRate > 0.1 || $latency > 10000) {
            return self::STATUS_DEGRADED;
        }
        
        return self::STATUS_HEALTHY;
    }
    
    public function getDashboard(): array
    {
        $allAgents = $this->getAllAgentsStatus();
        
        $statusCounts = [
            self::STATUS_HEALTHY => 0,
            self::STATUS_DEGRADED => 0,
            self::STATUS_UNHEALTHY => 0,
            self::STATUS_OFFLINE => 0,
        ];
        
        foreach ($allAgents as $agent) {
            $status = $agent['status'] ?? self::STATUS_OFFLINE;
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }
        }
        
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'total_agents' => count($allAgents),
            'by_status' => $statusCounts,
            'agents' => $allAgents,
        ];
    }
    
    public function unregisterAgent(string $agentId): void
    {
        $key = "{$this->prefix}:agent:{$agentId}";
        $heartbeatKey = "{$this->prefix}:heartbeat:{$agentId}";
        
        Cache::forget($key);
        Cache::forget($heartbeatKey);
        
        Log::info('[AgentHealthMonitor] Agent unregistered', ['agent_id' => $agentId]);
    }
    
    public static function make(): self
    {
        return new self();
    }
}
