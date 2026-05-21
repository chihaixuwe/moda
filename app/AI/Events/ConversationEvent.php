<?php

namespace App\AI\Events;

use Carbon\Carbon;

class ConversationEvent extends FashionEvent
{
    public const MESSAGE_TYPE_USER = 'user';
    public const MESSAGE_TYPE_ASSISTANT = 'assistant';
    public const MESSAGE_TYPE_SYSTEM = 'system';

    public const CONVERSATION_TYPE_STYLING = 'styling';
    public const CONVERSATION_TYPE_RECOMMENDATION = 'recommendation';
    public const CONVERSATION_TYPE_DESIGN = 'design';
    public const CONVERSATION_TYPE_SUPPORT = 'support';
    public const CONVERSATION_TYPE_GENERAL = 'general';

    public function __construct(
        string $userId,
        string $tenantId,
        array $payload = [],
        array $metadata = []
    ) {
        parent::__construct(
            self::EVENT_TYPE_CONVERSATION,
            $userId,
            $tenantId,
            $payload,
            $metadata
        );
    }

    public static function userMessage(
        string $userId,
        string $tenantId,
        string $conversationId,
        string $message,
        array $context = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'message_type' => self::MESSAGE_TYPE_USER,
                'conversation_id' => $conversationId,
                'message' => $message,
                'context' => $context,
            ],
            $sessionData
        );
    }

    public static function assistantMessage(
        string $userId,
        string $tenantId,
        string $conversationId,
        string $message,
        array $recommendations = [],
        array $actions = [],
        array $sessionData = []
    ): self {
        return new self(
            $userId,
            $tenantId,
            [
                'message_type' => self::MESSAGE_TYPE_ASSISTANT,
                'conversation_id' => $conversationId,
                'message' => $message,
                'recommendations' => $recommendations,
                'actions' => $actions,
            ],
            $sessionData
        );
    }

    public function withConversationType(string $type): self
    {
        $this->payload['conversation_type'] = $type;
        return $this;
    }

    public function withIntent(string $intent, float $confidence = 0.0): self
    {
        $this->payload['intent'] = $intent;
        $this->payload['intent_confidence'] = $confidence;
        return $this;
    }

    public function withEntities(array $entities): self
    {
        $this->payload['entities'] = $entities;
        return $this;
    }

    public function withSentiment(string $sentiment, float $score = 0.0): self
    {
        $this->payload['sentiment'] = $sentiment;
        $this->payload['sentiment_score'] = $score;
        return $this;
    }

    public function withFollowUpAction(string $action): self
    {
        $this->payload['follow_up_action'] = $action;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->payload['message'] ?? '';
    }

    public function getMessageType(): string
    {
        return $this->payload['message_type'] ?? self::MESSAGE_TYPE_USER;
    }

    public function getConversationId(): ?string
    {
        return $this->payload['conversation_id'] ?? null;
    }

    public function getConversationType(): string
    {
        return $this->payload['conversation_type'] ?? self::CONVERSATION_TYPE_GENERAL;
    }

    public function getIntent(): ?string
    {
        return $this->payload['intent'] ?? null;
    }

    public function getEntities(): array
    {
        return $this->payload['entities'] ?? [];
    }

    public function getRecommendations(): array
    {
        return $this->payload['recommendations'] ?? [];
    }

    public function getRecommendedProductIds(): array
    {
        $recommendations = $this->getRecommendations();
        return array_column($recommendations, 'product_id');
    }

    public function isStylingConversation(): bool
    {
        return $this->getConversationType() === self::CONVERSATION_TYPE_STYLING;
    }

    public function isRecommendationConversation(): bool
    {
        return $this->getConversationType() === self::CONVERSATION_TYPE_RECOMMENDATION;
    }
}
