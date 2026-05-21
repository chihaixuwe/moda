<?php

namespace App\AI\Agents\Collaboration;

use App\AI\Agents\Core\AgentMessage;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AgentConversation
{
    protected string $conversationId;
    protected string $topic;
    protected array $participants;
    protected Collection $messages;
    protected array $context;
    protected string $priority;
    protected Carbon $createdAt;
    protected ?Carbon $resolvedAt = null;
    protected ?string $resolution = null;
    protected bool $isActive = true;

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public function __construct(
        string $topic,
        array $participants = [],
        string $priority = self::PRIORITY_MEDIUM,
        array $context = []
    ) {
        $this->conversationId = uniqid('conv_', true);
        $this->topic = $topic;
        $this->participants = $participants;
        $this->messages = new Collection();
        $this->context = $context;
        $this->priority = $priority;
        $this->createdAt = Carbon::now();
    }

    public static function make(
        string $topic,
        array $participants = [],
        string $priority = self::PRIORITY_MEDIUM,
        array $context = []
    ): self {
        return new self($topic, $participants, $priority, $context);
    }

    public function getConversationId(): string
    {
        return $this->conversationId;
    }

    public function getTopic(): string
    {
        return $this->topic;
    }

    public function setTopic(string $topic): self
    {
        $this->topic = $topic;
        return $this;
    }

    public function getParticipants(): array
    {
        return $this->participants;
    }

    public function addParticipant(string $agentName): self
    {
        if (!in_array($agentName, $this->participants, true)) {
            $this->participants[] = $agentName;
        }
        return $this;
    }

    public function removeParticipant(string $agentName): self
    {
        $this->participants = array_filter(
            $this->participants,
            fn($p) => $p !== $agentName
        );
        return $this;
    }

    public function hasParticipant(string $agentName): bool
    {
        return in_array($agentName, $this->participants, true);
    }

    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function getLastMessage(): ?array
    {
        return $this->messages->last();
    }

    public function getMessagesFrom(string $agentName): Collection
    {
        return $this->messages->filter(fn($m) => ($m['from'] ?? '') === $agentName)->values();
    }

    public function getMessagesTo(string $agentName): Collection
    {
        return $this->messages->filter(fn($m) => ($m['to'] ?? '') === $agentName)->values();
    }

    public function message(
        string $from,
        string $to,
        string $content,
        array $payload = [],
        string $priority = null
    ): array {
        $message = [
            'message_id' => uniqid('msg_', true),
            'from' => $from,
            'to' => $to,
            'content' => $content,
            'payload' => $payload,
            'priority' => $priority ?? $this->priority,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'conversation_id' => $this->conversationId,
        ];

        $this->messages->push($message);

        if (!in_array($from, $this->participants, true)) {
            $this->addParticipant($from);
        }

        if ($to !== '*' && !in_array($to, $this->participants, true)) {
            $this->addParticipant($to);
        }

        return $message;
    }

    public function reply(
        string $from,
        string $to,
        string $content,
        array $payload = [],
        ?string $replyToMessageId = null
    ): array {
        $message = $this->message($from, $to, $content, $payload);

        if ($replyToMessageId) {
            $message['reply_to'] = $replyToMessageId;

            $index = $this->messages->search(fn($m) => ($m['message_id'] ?? '') === $replyToMessageId);
            if ($index !== false) {
                $thread = $this->messages[$index]['thread'] ?? [];
                $thread[] = $message['message_id'];
                $this->messages[$index]['thread'] = $thread;
            }
        }

        return $message;
    }

    public function broadcast(
        string $from,
        string $content,
        array $payload = []
    ): array {
        return $this->message($from, '*', $content, $payload);
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function setContext(array $context): self
    {
        $this->context = $context;
        return $this;
    }

    public function addContext(string $key, $value): self
    {
        $this->context[$key] = $value;
        return $this;
    }

    public function get(string $key, $default = null)
    {
        return $this->context[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->context[$key]);
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function isUrgent(): bool
    {
        return $this->priority === self::PRIORITY_URGENT;
    }

    public function isHigh(): bool
    {
        return $this->priority === self::PRIORITY_HIGH;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?Carbon
    {
        return $this->resolvedAt;
    }

    public function getResolution(): ?string
    {
        return $this->resolution;
    }

    public function resolve(string $resolution): self
    {
        $this->resolution = $resolution;
        $this->resolvedAt = Carbon::now();
        $this->isActive = false;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function isResolved(): bool
    {
        return !$this->isActive && $this->resolvedAt !== null;
    }

    public function getMessageCount(): int
    {
        return $this->messages->count();
    }

    public function getDuration(): string
    {
        $end = $this->resolvedAt ?? Carbon::now();
        return $this->createdAt->diffForHumans($end);
    }

    public function toArray(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'topic' => $this->topic,
            'participants' => $this->participants,
            'message_count' => $this->getMessageCount(),
            'messages' => $this->messages->toArray(),
            'context' => $this->context,
            'priority' => $this->priority,
            'created_at' => $this->createdAt->toDateTimeString(),
            'resolved_at' => $this->resolvedAt?->toDateTimeString(),
            'resolution' => $this->resolution,
            'is_active' => $this->isActive,
            'is_resolved' => $this->isResolved(),
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【Agent 对话】{$this->topic}\n";
        $text .= "对话 ID: {$this->conversationId}\n";
        $text .= "参与者: " . implode(', ', $this->participants) . "\n";
        $text .= "优先级: {$this->priority}\n";
        $text .= "状态: " . ($this->isActive ? '进行中' : '已解决') . "\n";
        $text .= "消息数: {$this->getMessageCount()}\n";
        $text .= "时长: {$this->getDuration()}\n";
        $text .= "\n---\n";

        foreach ($this->messages as $msg) {
            $from = $msg['from'] ?? 'unknown';
            $to = $msg['to'] ?? 'unknown';
            $content = $msg['content'] ?? '';
            $toLabel = $to === '*' ? '(广播)' : "→ {$to}";
            $text .= "[{$from}] {$toLabel}\n";
            $text .= "  {$content}\n";
            $text .= "\n";
        }

        if ($this->resolution) {
            $text .= "---\n";
            $text .= "【解决结果】\n";
            $text .= "{$this->resolution}\n";
        }

        return $text;
    }
}
