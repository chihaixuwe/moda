<?php

namespace App\AI\Events;

use Carbon\Carbon;

abstract class FashionEvent
{
    public string $eventId;

    public string $eventType;

    public string $userId;

    public string $tenantId;

    public array $payload;

    public Carbon $timestamp;

    public array $metadata;

    public const EVENT_TYPE_BEHAVIOR = 'behavior';
    public const EVENT_TYPE_TRY_ON = 'try_on';
    public const EVENT_TYPE_PURCHASE = 'purchase';
    public const EVENT_TYPE_SEARCH = 'search';
    public const EVENT_TYPE_CONVERSATION = 'conversation';
    public const EVENT_TYPE_TREND_CAPTURE = 'trend_capture';

    public const WEIGHTS = [
        'view' => 1,
        'click' => 2,
        'like' => 3,
        'save' => 5,
        'try_on' => 8,
        'add_to_cart' => 10,
        'purchase' => 15,
        'repeat_purchase' => 30,
        'conversation' => 12,
    ];

    public function __construct(
        string $eventType,
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        $this->eventId = uniqid('fashion_event_', true);
        $this->eventType = $eventType;
        $this->userId = $userId;
        $this->tenantId = $tenantId;
        $this->payload = $payload;
        $this->metadata = $metadata;
        $this->timestamp = Carbon::now();
    }

    public static function make(
        string $eventType,
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ): self {
        $class = match ($eventType) {
            self::EVENT_TYPE_BEHAVIOR => BehaviorEvent::class,
            self::EVENT_TYPE_TRY_ON => TryOnEvent::class,
            self::EVENT_TYPE_PURCHASE => PurchaseEvent::class,
            self::EVENT_TYPE_SEARCH => SearchEvent::class,
            self::EVENT_TYPE_CONVERSATION => ConversationEvent::class,
            self::EVENT_TYPE_TREND_CAPTURE => TrendCaptureEvent::class,
            default => static::class,
        };

        return new $class($eventType, $userId, $tenantId, $payload, $metadata);
    }

    public function getWeight(): int
    {
        $action = $this->payload['action'] ?? $this->eventType;
        return self::WEIGHTS[$action] ?? 1;
    }

    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_type' => $this->eventType,
            'user_id' => $this->userId,
            'tenant_id' => $this->tenantId,
            'payload' => $this->payload,
            'metadata' => $this->metadata,
            'timestamp' => $this->timestamp->toDateTimeString(),
            'weight' => $this->getWeight(),
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }
}
