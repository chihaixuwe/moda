<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EventSubscriber
{
    protected RedisEventBus $redisEventBus;
    protected array $subscribers = [];
    protected array $wildcardSubscribers = [];
    
    public function __construct(?RedisEventBus $redisEventBus = null)
    {
        $this->redisEventBus = $redisEventBus ?? RedisEventBus::make();
        
        Log::info('[EventSubscriber] Initialized');
    }
    
    public function subscribe(string $eventName, callable $handler, int $priority = 100): self
    {
        if (!isset($this->subscribers[$eventName])) {
            $this->subscribers[$eventName] = [];
        }
        
        $this->subscribers[$eventName][] = [
            'handler' => $handler,
            'priority' => $priority,
        ];
        
        usort($this->subscribers[$eventName], function ($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });
        
        Log::debug('[EventSubscriber] Subscribed to event', [
            'event' => $eventName,
            'priority' => $priority,
        ]);
        
        return $this;
    }
    
    public function subscribeWildcard(string $pattern, callable $handler, int $priority = 100): self
    {
        if (!isset($this->wildcardSubscribers[$pattern])) {
            $this->wildcardSubscribers[$pattern] = [];
        }
        
        $this->wildcardSubscribers[$pattern][] = [
            'handler' => $handler,
            'priority' => $priority,
        ];
        
        Log::debug('[EventSubscriber] Subscribed to wildcard pattern', [
            'pattern' => $pattern,
            'priority' => $priority,
        ]);
        
        return $this;
    }
    
    public function unsubscribe(string $eventName, ?callable $handler = null): self
    {
        if ($handler === null) {
            unset($this->subscribers[$eventName]);
        } else {
            if (isset($this->subscribers[$eventName])) {
                $this->subscribers[$eventName] = array_filter(
                    $this->subscribers[$eventName],
                    fn($sub) => $sub['handler'] !== $handler
                );
            }
        }
        
        Log::debug('[EventSubscriber] Unsubscribed from event', ['event' => $eventName]);
        
        return $this;
    }
    
    public function getSubscribers(string $eventName): array
    {
        $subscribers = $this->subscribers[$eventName] ?? [];
        
        foreach ($this->wildcardSubscribers as $pattern => $patternSubscribers) {
            if (fnmatch($pattern, $eventName)) {
                $subscribers = array_merge($subscribers, $patternSubscribers);
            }
        }
        
        usort($subscribers, function ($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });
        
        return $subscribers;
    }
    
    public function hasSubscribers(string $eventName): bool
    {
        return !empty($this->getSubscribers($eventName));
    }
    
    public function dispatch(AIEvent $event): array
    {
        $subscribers = $this->getSubscribers($event->getName());
        
        if (empty($subscribers)) {
            return [
                'success' => true,
                'handled' => false,
                'message' => 'No subscribers for this event',
            ];
        }
        
        $results = [
            'event_uuid' => $event->getUuid(),
            'event_name' => $event->getName(),
            'started_at' => Carbon::now()->toDateTimeString(),
            'handlers' => [],
            'success' => true,
        ];
        
        foreach ($subscribers as $subscriber) {
            try {
                $startTime = microtime(true);
                $handlerResult = call_user_func($subscriber['handler'], $event);
                $endTime = microtime(true);
                
                $results['handlers'][] = [
                    'success' => true,
                    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
                    'result' => $handlerResult,
                ];
            } catch (\Exception $e) {
                Log::error('[EventSubscriber] Handler failed', [
                    'event' => $event->getName(),
                    'error' => $e->getMessage(),
                ]);
                
                $results['handlers'][] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
                $results['success'] = false;
            }
        }
        
        $results['completed_at'] = Carbon::now()->toDateTimeString();
        
        return $results;
    }
    
    public function listSubscribers(): array
    {
        return [
            'specific' => array_keys($this->subscribers),
            'wildcard' => array_keys($this->wildcardSubscribers),
        ];
    }
    
    public static function make(?RedisEventBus $redisEventBus = null): self
    {
        return new self($redisEventBus);
    }
}
