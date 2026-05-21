<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EventConsumer
{
    protected RedisEventBus $redisEventBus;
    protected EventSubscriber $eventSubscriber;
    protected string $consumerName;
    protected string $groupName;
    protected bool $running = false;
    protected int $processedCount = 0;
    protected int $errorCount = 0;
    
    public function __construct(
        string $consumerName,
        string $groupName = RedisEventBus::GROUP_EVENTS,
        ?RedisEventBus $redisEventBus = null,
        ?EventSubscriber $eventSubscriber = null
    ) {
        $this->consumerName = $consumerName;
        $this->groupName = $groupName;
        $this->redisEventBus = $redisEventBus ?? RedisEventBus::make();
        $this->eventSubscriber = $eventSubscriber ?? EventSubscriber::make();
        
        $this->redisEventBus->createConsumerGroup(RedisEventBus::STREAM_EVENTS, $this->groupName);
        
        Log::info('[EventConsumer] Initialized', [
            'consumer_name' => $this->consumerName,
            'group_name' => $this->groupName,
        ]);
    }
    
    public function consume(int $maxMessages = 100, int $maxTimeSeconds = 300): array
    {
        if (!$this->redisEventBus->isEnabled()) {
            Log::warning('[EventConsumer] Redis Event Bus is disabled');
            return ['success' => false, 'error' => 'Redis Event Bus is disabled'];
        }
        
        $this->running = true;
        $this->processedCount = 0;
        $this->errorCount = 0;
        
        $startTime = time();
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'consumer' => $this->consumerName,
            'group' => $this->groupName,
            'processed' => 0,
            'errors' => 0,
            'messages' => [],
        ];
        
        Log::info('[EventConsumer] Starting consumption', [
            'max_messages' => $maxMessages,
            'max_time' => $maxTimeSeconds,
        ]);
        
        while ($this->running && $this->processedCount < $maxMessages && (time() - $startTime) < $maxTimeSeconds) {
            $messages = $this->redisEventBus->readGroup(
                RedisEventBus::STREAM_EVENTS,
                $this->groupName,
                $this->consumerName,
                10,
                1000
            );
            
            if (empty($messages)) {
                usleep(100000);
                continue;
            }
            
            foreach ($messages as $streamName => $streamMessages) {
                foreach ($streamMessages as $messageId => $messageData) {
                    try {
                        $processResult = $this->processMessage($messageId, $messageData);
                        $results['messages'][] = $processResult;
                        
                        if ($processResult['success']) {
                            $this->processedCount++;
                            $this->redisEventBus->acknowledge(
                                RedisEventBus::STREAM_EVENTS,
                                $this->groupName,
                                [$messageId]
                            );
                        } else {
                            $this->errorCount++;
                        }
                    } catch (\Exception $e) {
                        Log::error('[EventConsumer] Failed to process message', [
                            'message_id' => $messageId,
                            'error' => $e->getMessage(),
                        ]);
                        $this->errorCount++;
                        $results['messages'][] = [
                            'message_id' => $messageId,
                            'success' => false,
                            'error' => $e->getMessage(),
                        ];
                    }
                }
            }
        }
        
        $results['processed'] = $this->processedCount;
        $results['errors'] = $this->errorCount;
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        Log::info('[EventConsumer] Consumption completed', [
            'processed' => $this->processedCount,
            'errors' => $this->errorCount,
        ]);
        
        return $results;
    }
    
    protected function processMessage(string $messageId, array $messageData): array
    {
        $startTime = microtime(true);
        
        Log::debug('[EventConsumer] Processing message', [
            'message_id' => $messageId,
            'data' => $messageData,
        ]);
        
        $eventName = $messageData['event_name'] ?? '';
        $payload = json_decode($messageData['payload'] ?? '{}', true);
        $tenantId = isset($messageData['tenant_id']) ? (int)$messageData['tenant_id'] : null;
        $priority = $messageData['priority'] ?? AIEvent::PRIORITY_MEDIUM;
        
        $event = new class($eventName, $payload, $tenantId, $priority) extends AIEvent {};
        
        $dispatchResult = $this->eventSubscriber->dispatch($event);
        
        $endTime = microtime(true);
        
        return [
            'message_id' => $messageId,
            'event_uuid' => $messageData['event_uuid'] ?? '',
            'event_name' => $eventName,
            'success' => $dispatchResult['success'] ?? true,
            'duration_ms' => round(($endTime - $startTime) * 1000, 2),
            'dispatch_result' => $dispatchResult,
        ];
    }
    
    public function stop(): void
    {
        $this->running = false;
        Log::info('[EventConsumer] Stopping consumer', [
            'consumer_name' => $this->consumerName,
        ]);
    }
    
    public function getStats(): array
    {
        return [
            'consumer_name' => $this->consumerName,
            'group_name' => $this->groupName,
            'running' => $this->running,
            'processed' => $this->processedCount,
            'errors' => $this->errorCount,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }
    
    public function subscribe(string $eventName, callable $handler, int $priority = 100): self
    {
        $this->eventSubscriber->subscribe($eventName, $handler, $priority);
        return $this;
    }
    
    public static function make(
        string $consumerName,
        string $groupName = RedisEventBus::GROUP_EVENTS,
        ?RedisEventBus $redisEventBus = null,
        ?EventSubscriber $eventSubscriber = null
    ): self {
        return new self($consumerName, $groupName, $redisEventBus, $eventSubscriber);
    }
}
