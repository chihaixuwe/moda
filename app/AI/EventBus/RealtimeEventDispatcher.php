<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;

class RealtimeEventDispatcher
{
    public const CHANNEL_ADMIN = 'admin';
    public const CHANNEL_OPENCRAW = 'opencraw';
    public const CHANNEL_POS = 'pos';
    public const CHANNEL_AGENTS = 'agents';
    public const CHANNEL_RUNTIME = 'runtime';
    
    protected RedisEventBus $redisEventBus;
    protected array $channelSubscribers = [];
    protected bool $broadcastEnabled;
    
    public function __construct(?RedisEventBus $redisEventBus = null)
    {
        $this->redisEventBus = $redisEventBus ?? RedisEventBus::make();
        $this->broadcastEnabled = env('BROADCAST_DRIVER') !== 'null' && env('BROADCAST_DRIVER') !== 'log';
        
        Log::info('[RealtimeEventDispatcher] Initialized', [
            'broadcast_enabled' => $this->broadcastEnabled,
        ]);
    }
    
    public function dispatch(AIEvent $event, array $channels = []): array
    {
        $channels = $channels ?: $this->getDefaultChannels($event);
        
        Log::info('[RealtimeEventDispatcher] Dispatching realtime event', [
            'event_uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'channels' => $channels,
        ]);
        
        $results = [
            'event_uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'started_at' => Carbon::now()->toDateTimeString(),
            'channels' => [],
        ];
        
        foreach ($channels as $channel) {
            $channelResult = $this->dispatchToChannel($event, $channel);
            $results['channels'][$channel] = $channelResult;
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        return $results;
    }
    
    protected function dispatchToChannel(AIEvent $event, string $channel): array
    {
        $result = [
            'channel' => $channel,
            'success' => true,
        ];
        
        if ($this->broadcastEnabled) {
            try {
                $broadcastData = [
                    'uuid' => $event->getUuid(),
                    'name' => $event->getName(),
                    'payload' => $event->getPayload(),
                    'priority' => $event->getPriority(),
                    'occurred_at' => $event->getOccurredAt()->toDateTimeString(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                ];
                
                $channelName = $this->getChannelName($channel);
                Broadcast::channel($channelName)->dispatch((object)$broadcastData);
                
                Log::debug('[RealtimeEventDispatcher] Broadcast sent', [
                    'channel' => $channelName,
                    'event' => $event->getName(),
                ]);
            } catch (\Exception $e) {
                Log::error('[RealtimeEventDispatcher] Broadcast failed', [
                    'channel' => $channel,
                    'error' => $e->getMessage(),
                ]);
                $result['success'] = false;
                $result['error'] = $e->getMessage();
            }
        }
        
        if (isset($this->channelSubscribers[$channel])) {
            foreach ($this->channelSubscribers[$channel] as $subscriber) {
                try {
                    call_user_func($subscriber, $event, $channel);
                } catch (\Exception $e) {
                    Log::error('[RealtimeEventDispatcher] Channel subscriber failed', [
                        'channel' => $channel,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
        
        return $result;
    }
    
    public function subscribeToChannel(string $channel, callable $handler): self
    {
        if (!isset($this->channelSubscribers[$channel])) {
            $this->channelSubscribers[$channel] = [];
        }
        
        $this->channelSubscribers[$channel][] = $handler;
        
        Log::debug('[RealtimeEventDispatcher] Subscribed to channel', ['channel' => $channel]);
        
        return $this;
    }
    
    public function dispatchCrawlerProgress(string $crawlerId, array $progress): array
    {
        $event = new class(
            'crawler.progress',
            array_merge(['crawler_id' => $crawlerId], $progress)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_OPENCRAW, self::CHANNEL_ADMIN]);
    }
    
    public function dispatchAgentStatus(string $agentId, string $status, array $details = []): array
    {
        $event = new class(
            'agent.status',
            array_merge(['agent_id' => $agentId, 'status' => $status], $details)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_AGENTS, self::CHANNEL_ADMIN]);
    }
    
    public function dispatchQueueStatus(array $queueStats): array
    {
        $event = new class('queue.status', $queueStats) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_RUNTIME, self::CHANNEL_ADMIN]);
    }
    
    public function dispatchGenerationProgress(string $generationId, array $progress): array
    {
        $event = new class(
            'generation.progress',
            array_merge(['generation_id' => $generationId], $progress)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_RUNTIME, self::CHANNEL_ADMIN]);
    }
    
    public function dispatch3DRendering(string $renderId, array $status): array
    {
        $event = new class(
            '3d.rendering',
            array_merge(['render_id' => $renderId], $status)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_RUNTIME, self::CHANNEL_ADMIN]);
    }
    
    public function dispatchPOSSync(string $syncId, array $syncData): array
    {
        $event = new class(
            'pos.sync',
            array_merge(['sync_id' => $syncId], $syncData)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_POS, self::CHANNEL_ADMIN]);
    }
    
    public function dispatchEvolutionMutation(string $evolutionId, array $mutation): array
    {
        $event = new class(
            'evolution.mutation',
            array_merge(['evolution_id' => $evolutionId], $mutation)
        ) extends AIEvent {};
        
        return $this->dispatch($event, [self::CHANNEL_RUNTIME, self::CHANNEL_ADMIN]);
    }
    
    protected function getDefaultChannels(AIEvent $event): array
    {
        $eventName = $event->getName();
        
        if (str_starts_with($eventName, 'crawler.')) {
            return [self::CHANNEL_OPENCRAW, self::CHANNEL_ADMIN];
        }
        
        if (str_starts_with($eventName, 'agent.')) {
            return [self::CHANNEL_AGENTS, self::CHANNEL_ADMIN];
        }
        
        if (str_starts_with($eventName, 'pos.')) {
            return [self::CHANNEL_POS, self::CHANNEL_ADMIN];
        }
        
        return [self::CHANNEL_ADMIN];
    }
    
    protected function getChannelName(string $channel): string
    {
        return 'deepay.' . $channel;
    }
    
    public function isBroadcastEnabled(): bool
    {
        return $this->broadcastEnabled;
    }
    
    public static function make(?RedisEventBus $redisEventBus = null): self
    {
        return new self($redisEventBus);
    }
}
