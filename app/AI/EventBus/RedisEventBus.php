<?php

namespace App\AI\EventBus;

use App\AI\Admin\AIConfigCenter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class RedisEventBus
{
    public const STREAM_EVENTS = 'ai_events';
    public const STREAM_QUEUE = 'ai_queue';
    public const STREAM_RUNTIME = 'ai_runtime';
    
    public const GROUP_EVENTS = 'ai_event_consumers';
    public const GROUP_QUEUE = 'ai_queue_workers';
    
    protected ?AIConfigCenter $configCenter;
    protected bool $enabled;
    protected string $streamPrefix;
    
    public function __construct(?AIConfigCenter $configCenter = null)
    {
        $this->configCenter = $configCenter ?? AIConfigCenter::make();
        $redisConfig = $this->configCenter->getProvider(AIConfigCenter::PROVIDER_REDIS);
        $this->enabled = $redisConfig['enabled'] ?? false;
        $this->streamPrefix = env('REDIS_STREAM_PREFIX', 'deepay_');
        
        Log::info('[RedisEventBus] Initialized', [
            'enabled' => $this->enabled,
        ]);
    }
    
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
    
    public function publish(AIEvent $event): array
    {
        if (!$this->enabled) {
            Log::warning('[RedisEventBus] Redis Event Bus is disabled');
            return ['success' => false, 'error' => 'Redis Event Bus is disabled'];
        }
        
        try {
            $streamName = $this->getStreamName(self::STREAM_EVENTS);
            $eventData = $event->toArray();
            
            $messageId = Redis::xAdd($streamName, '*', [
                'event_uuid' => $event->getUuid(),
                'event_name' => $event->getName(),
                'priority' => $event->getPriority(),
                'payload' => json_encode($event->getPayload(), JSON_UNESCAPED_UNICODE),
                'tenant_id' => $event->getTenantId() ?? 0,
                'occurred_at' => $event->getOccurredAt()->toDateTimeString(),
                'created_at' => Carbon::now()->toDateTimeString(),
            ]);
            
            Log::info('[RedisEventBus] Event published', [
                'event_uuid' => $event->getUuid(),
                'event_name' => $event->getName(),
                'message_id' => $messageId,
            ]);
            
            return [
                'success' => true,
                'message_id' => $messageId,
                'event_uuid' => $event->getUuid(),
            ];
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to publish event', [
                'error' => $e->getMessage(),
                'event' => $event->toArray(),
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function publishToQueue(AIEvent $event, string $queue = 'default'): array
    {
        if (!$this->enabled) {
            Log::warning('[RedisEventBus] Redis Event Bus is disabled');
            return ['success' => false, 'error' => 'Redis Event Bus is disabled'];
        }
        
        try {
            $streamName = $this->getStreamName(self::STREAM_QUEUE);
            $eventData = $event->toArray();
            
            $messageId = Redis::xAdd($streamName, '*', [
                'event_uuid' => $event->getUuid(),
                'event_name' => $event->getName(),
                'priority' => $event->getPriority(),
                'queue' => $queue,
                'payload' => json_encode($event->getPayload(), JSON_UNESCAPED_UNICODE),
                'tenant_id' => $event->getTenantId() ?? 0,
                'occurred_at' => $event->getOccurredAt()->toDateTimeString(),
                'created_at' => Carbon::now()->toDateTimeString(),
            ]);
            
            Log::info('[RedisEventBus] Event queued', [
                'event_uuid' => $event->getUuid(),
                'event_name' => $event->getName(),
                'queue' => $queue,
                'message_id' => $messageId,
            ]);
            
            return [
                'success' => true,
                'message_id' => $messageId,
                'event_uuid' => $event->getUuid(),
                'queue' => $queue,
            ];
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to queue event', [
                'error' => $e->getMessage(),
                'event' => $event->toArray(),
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function readStream(string $streamName, string $lastId = '0', int $count = 10, int $blockMs = 0): array
    {
        if (!$this->enabled) {
            return [];
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            
            if ($blockMs > 0) {
                $result = Redis::xRead([$fullStreamName => $lastId], $count, $blockMs);
            } else {
                $result = Redis::xRange($fullStreamName, $lastId, '+', $count);
            }
            
            return $result ?? [];
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to read stream', [
                'stream' => $streamName,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }
    
    public function createConsumerGroup(string $streamName, string $groupName, string $startId = '0'): bool
    {
        if (!$this->enabled) {
            return false;
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            Redis::xGroup('CREATE', $fullStreamName, $groupName, $startId, true);
            Log::info('[RedisEventBus] Consumer group created', [
                'stream' => $streamName,
                'group' => $groupName,
            ]);
            return true;
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'BUSYGROUP') === false) {
                Log::error('[RedisEventBus] Failed to create consumer group', [
                    'stream' => $streamName,
                    'group' => $groupName,
                    'error' => $e->getMessage(),
                ]);
                return false;
            }
            return true;
        }
    }
    
    public function readGroup(string $streamName, string $groupName, string $consumerName, int $count = 10, int $blockMs = 5000): array
    {
        if (!$this->enabled) {
            return [];
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            
            $result = Redis::xReadGroup(
                $groupName,
                $consumerName,
                [$fullStreamName => '>'],
                $count,
                $blockMs
            );
            
            return $result ?? [];
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to read group', [
                'stream' => $streamName,
                'group' => $groupName,
                'consumer' => $consumerName,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }
    
    public function acknowledge(string $streamName, string $groupName, array $messageIds): bool
    {
        if (!$this->enabled) {
            return false;
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            Redis::xAck($fullStreamName, $groupName, $messageIds);
            Log::debug('[RedisEventBus] Messages acknowledged', [
                'stream' => $streamName,
                'group' => $groupName,
                'count' => count($messageIds),
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to acknowledge messages', [
                'stream' => $streamName,
                'group' => $groupName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function getStreamLength(string $streamName): int
    {
        if (!$this->enabled) {
            return 0;
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            return Redis::xLen($fullStreamName) ?? 0;
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to get stream length', [
                'stream' => $streamName,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }
    
    public function trimStream(string $streamName, int $maxLength): bool
    {
        if (!$this->enabled) {
            return false;
        }
        
        try {
            $fullStreamName = $this->getStreamName($streamName);
            Redis::xTrim($fullStreamName, 'MAXLEN', '~', $maxLength);
            Log::info('[RedisEventBus] Stream trimmed', [
                'stream' => $streamName,
                'max_length' => $maxLength,
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('[RedisEventBus] Failed to trim stream', [
                'stream' => $streamName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    
    public function getStatus(): array
    {
        return [
            'enabled' => $this->enabled,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'streams' => [
                self::STREAM_EVENTS => $this->getStreamLength(self::STREAM_EVENTS),
                self::STREAM_QUEUE => $this->getStreamLength(self::STREAM_QUEUE),
                self::STREAM_RUNTIME => $this->getStreamLength(self::STREAM_RUNTIME),
            ],
        ];
    }
    
    protected function getStreamName(string $name): string
    {
        return $this->streamPrefix . $name;
    }
    
    public static function make(?AIConfigCenter $configCenter = null): self
    {
        return new self($configCenter);
    }
}
