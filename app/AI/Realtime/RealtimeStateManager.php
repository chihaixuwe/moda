<?php

namespace App\AI\Realtime;

use App\AI\EventBus\RealtimeEventDispatcher;
use App\AI\Admin\AdminOS;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class RealtimeStateManager
{
    public const STATE_CRAWLER = 'crawler';
    public const STATE_AGENT = 'agent';
    public const STATE_QUEUE = 'queue';
    public const STATE_GENERATION = 'generation';
    public const STATE_3D = '3d';
    public const STATE_POS = 'pos';
    public const STATE_EVOLUTION = 'evolution';
    
    protected RealtimeEventDispatcher $dispatcher;
    protected AdminOS $adminOS;
    protected int $cacheTtl;
    
    public function __construct(
        ?RealtimeEventDispatcher $dispatcher = null,
        ?AdminOS $adminOS = null
    ) {
        $this->dispatcher = $dispatcher ?? RealtimeEventDispatcher::make();
        $this->adminOS = $adminOS ?? AdminOS::make();
        $this->cacheTtl = 60;
        
        Log::info('[RealtimeStateManager] Initialized');
    }
    
    public function updateCrawlerState(string $crawlerId, array $state): array
    {
        $state = array_merge([
            'crawler_id' => $crawlerId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $state);
        
        $this->cacheState(self::STATE_CRAWLER, $crawlerId, $state);
        $this->dispatcher->dispatchCrawlerProgress($crawlerId, $state);
        
        Log::debug('[RealtimeStateManager] Crawler state updated', [
            'crawler_id' => $crawlerId,
            'state' => $state,
        ]);
        
        return $state;
    }
    
    public function updateAgentState(string $agentId, string $status, array $details = []): array
    {
        $state = array_merge([
            'agent_id' => $agentId,
            'status' => $status,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $details);
        
        $this->cacheState(self::STATE_AGENT, $agentId, $state);
        $this->dispatcher->dispatchAgentStatus($agentId, $status, $details);
        
        Log::debug('[RealtimeStateManager] Agent state updated', [
            'agent_id' => $agentId,
            'status' => $status,
        ]);
        
        return $state;
    }
    
    public function updateQueueState(array $queueStats): array
    {
        $state = array_merge([
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $queueStats);
        
        $this->cacheState(self::STATE_QUEUE, 'global', $state);
        $this->dispatcher->dispatchQueueStatus($state);
        
        return $state;
    }
    
    public function updateGenerationState(string $generationId, array $progress): array
    {
        $state = array_merge([
            'generation_id' => $generationId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $progress);
        
        $this->cacheState(self::STATE_GENERATION, $generationId, $state);
        $this->dispatcher->dispatchGenerationProgress($generationId, $state);
        
        Log::debug('[RealtimeStateManager] Generation state updated', [
            'generation_id' => $generationId,
        ]);
        
        return $state;
    }
    
    public function update3DState(string $renderId, array $status): array
    {
        $state = array_merge([
            'render_id' => $renderId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $status);
        
        $this->cacheState(self::STATE_3D, $renderId, $state);
        $this->dispatcher->dispatch3DRendering($renderId, $state);
        
        Log::debug('[RealtimeStateManager] 3D state updated', [
            'render_id' => $renderId,
        ]);
        
        return $state;
    }
    
    public function updatePOSState(string $syncId, array $syncData): array
    {
        $state = array_merge([
            'sync_id' => $syncId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $syncData);
        
        $this->cacheState(self::STATE_POS, $syncId, $state);
        $this->dispatcher->dispatchPOSSync($syncId, $state);
        
        Log::debug('[RealtimeStateManager] POS state updated', [
            'sync_id' => $syncId,
        ]);
        
        return $state;
    }
    
    public function updateEvolutionState(string $evolutionId, array $mutation): array
    {
        $state = array_merge([
            'evolution_id' => $evolutionId,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ], $mutation);
        
        $this->cacheState(self::STATE_EVOLUTION, $evolutionId, $state);
        $this->dispatcher->dispatchEvolutionMutation($evolutionId, $state);
        
        Log::debug('[RealtimeStateManager] Evolution state updated', [
            'evolution_id' => $evolutionId,
        ]);
        
        return $state;
    }
    
    public function getState(string $type, string $id): ?array
    {
        $cacheKey = $this->getCacheKey($type, $id);
        return Cache::get($cacheKey);
    }
    
    public function getAllStates(string $type): array
    {
        $pattern = $this->getCacheKey($type, '*');
        $keys = Cache::getStore()->getPrefix() . $pattern;
        
        $states = [];
        $allKeys = Cache::getStore()->connection()->keys('*');
        
        foreach ($allKeys as $key) {
            if (strpos($key, $this->getCacheKey($type, '')) !== false) {
                $state = Cache::get(str_replace(Cache::getStore()->getPrefix(), '', $key));
                if ($state) {
                    $states[] = $state;
                }
            }
        }
        
        return $states;
    }
    
    public function getDashboardSnapshot(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'crawlers' => $this->getAllStates(self::STATE_CRAWLER),
            'agents' => $this->getAllStates(self::STATE_AGENT),
            'queue' => $this->getState(self::STATE_QUEUE, 'global'),
            'generations' => $this->getAllStates(self::STATE_GENERATION),
            'rendering_3d' => $this->getAllStates(self::STATE_3D),
            'pos_sync' => $this->getAllStates(self::STATE_POS),
            'evolution' => $this->getAllStates(self::STATE_EVOLUTION),
            'adminos_dashboard' => $this->adminOS->getDashboard(),
        ];
    }
    
    protected function cacheState(string $type, string $id, array $state): void
    {
        $cacheKey = $this->getCacheKey($type, $id);
        Cache::put($cacheKey, $state, now()->addMinutes($this->cacheTtl));
    }
    
    protected function getCacheKey(string $type, string $id): string
    {
        return "realtime_state:{$type}:{$id}";
    }
    
    public static function make(
        ?RealtimeEventDispatcher $dispatcher = null,
        ?AdminOS $adminOS = null
    ): self {
        return new self($dispatcher, $adminOS);
    }
}
