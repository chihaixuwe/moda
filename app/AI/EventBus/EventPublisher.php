<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EventPublisher
{
    protected RedisEventBus $redisEventBus;
    protected AIEventDispatcher $eventDispatcher;
    protected AIEventHistory $eventHistory;
    
    public function __construct(
        ?RedisEventBus $redisEventBus = null,
        ?AIEventDispatcher $eventDispatcher = null,
        ?AIEventHistory $eventHistory = null
    ) {
        $this->redisEventBus = $redisEventBus ?? RedisEventBus::make();
        $this->eventDispatcher = $eventDispatcher ?? AIEventDispatcher::make();
        $this->eventHistory = $eventHistory ?? AIEventHistory::make();
        
        Log::info('[EventPublisher] Initialized');
    }
    
    public function publish(AIEvent $event, array $options = []): array
    {
        $options = array_merge([
            'sync' => false,
            'queue' => 'default',
            'persist' => true,
        ], $options);
        
        Log::info('[EventPublisher] Publishing event', [
            'event_uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'sync' => $options['sync'],
        ]);
        
        $results = [
            'event_uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'started_at' => Carbon::now()->toDateTimeString(),
        ];
        
        if ($options['persist']) {
            $this->eventHistory->record($event);
            $results['persisted'] = true;
        }
        
        if ($options['sync']) {
            $dispatchResult = $this->eventDispatcher->dispatch($event);
            $results['sync_dispatch'] = $dispatchResult;
        }
        
        if ($this->redisEventBus->isEnabled()) {
            if ($options['sync']) {
                $redisResult = $this->redisEventBus->publish($event);
            } else {
                $redisResult = $this->redisEventBus->publishToQueue($event, $options['queue']);
            }
            $results['redis'] = $redisResult;
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        return $results;
    }
    
    public function publishSync(AIEvent $event): array
    {
        return $this->publish($event, ['sync' => true]);
    }
    
    public function publishAsync(AIEvent $event, string $queue = 'default'): array
    {
        return $this->publish($event, ['sync' => false, 'queue' => $queue]);
    }
    
    public function publishBatch(array $events, array $options = []): array
    {
        $results = [
            'started_at' => Carbon::now()->toDateTimeString(),
            'total' => count($events),
            'success' => 0,
            'failed' => 0,
            'events' => [],
        ];
        
        foreach ($events as $event) {
            try {
                $eventResult = $this->publish($event, $options);
                $results['events'][] = $eventResult;
                $results['success']++;
            } catch (\Exception $e) {
                $results['events'][] = [
                    'error' => $e->getMessage(),
                    'event' => $event->toArray(),
                ];
                $results['failed']++;
            }
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        Log::info('[EventPublisher] Batch publish completed', [
            'total' => $results['total'],
            'success' => $results['success'],
            'failed' => $results['failed'],
        ]);
        
        return $results;
    }
    
    public static function make(
        ?RedisEventBus $redisEventBus = null,
        ?AIEventDispatcher $eventDispatcher = null,
        ?AIEventHistory $eventHistory = null
    ): self {
        return new self($redisEventBus, $eventDispatcher, $eventHistory);
    }
}
