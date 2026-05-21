<?php

namespace App\AI\EventBus;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Redis Streams Runtime Bus
 * 分布式事件流处理核心
 * 
 * Streams:
 * - fashion.events (用户行为事件)
 * - fashion.runtime (运行时信号)
 * - fashion.memory (内存更新)
 * - fashion.recommendation (推荐结果)
 * - fashion.telemetry (遥测数据)
 * - fashion.workflow (工作流事件)
 * - fashion.graph (图变化)
 * - fashion.embedding (向量操作)
 */
class RedisStreamsBus
{
    // Stream Topics
    public const STREAM_EVENTS = 'fashion.events';
    public const STREAM_RUNTIME = 'fashion.runtime';
    public const STREAM_MEMORY = 'fashion.memory';
    public const STREAM_RECOMMENDATION = 'fashion.recommendation';
    public const STREAM_TELEMETRY = 'fashion.telemetry';
    public const STREAM_WORKFLOW = 'fashion.workflow';
    public const STREAM_GRAPH = 'fashion.graph';
    public const STREAM_EMBEDDING = 'fashion.embedding';

    protected string $redisConnection = 'default';
    protected int $maxStreamLength = 10000;
    protected string $consumerGroup = 'fashion-runtime';

    public function __construct()
    {
        Log::info('[RedisStreamsBus] Initialized');
        $this->initializeStreams();
    }

    /**
     * 初始化所有 Stream Topics 和 Consumer Groups
     */
    protected function initializeStreams(): void
    {
        $streams = [
            self::STREAM_EVENTS,
            self::STREAM_RUNTIME,
            self::STREAM_MEMORY,
            self::STREAM_RECOMMENDATION,
            self::STREAM_TELEMETRY,
            self::STREAM_WORKFLOW,
            self::STREAM_GRAPH,
            self::STREAM_EMBEDDING,
        ];

        foreach ($streams as $stream) {
            try {
                // 检查 consumer group 是否存在
                Redis::connection($this->redisConnection)->xinfo('groups', $stream);
            } catch (\Exception $e) {
                // Consumer group 不存在，创建它
                try {
                    Redis::connection($this->redisConnection)->xgroup(
                        'create',
                        $stream,
                        $this->consumerGroup,
                        '$',
                        'MKSTREAM'
                    );
                    Log::info('[RedisStreamsBus] Created consumer group', [
                        'stream' => $stream,
                        'group' => $this->consumerGroup,
                    ]);
                } catch (\Exception $e) {
                    Log::warning('[RedisStreamsBus] Consumer group creation failed', [
                        'stream' => $stream,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 发布用户事件
     * (页面浏览、点击、收藏、购买等)
     */
    public function publishUserEvent(string $userId, string $eventType, array $data = []): string
    {
        $eventId = uniqid('evt_', true);
        $payload = array_merge([
            'event_id' => $eventId,
            'event_type' => $eventType,
            'user_id' => $userId,
            'timestamp' => now()->toIso8601String(),
            'source' => 'user_action',
        ], $data);

        return $this->publish(self::STREAM_EVENTS, $payload);
    }

    /**
     * 发布运行时信号
     * (Agent 状态、Workflow 进度)
     */
    public function publishRuntimeSignal(string $agentId, string $status, array $details = []): string
    {
        $payload = array_merge([
            'agent_id' => $agentId,
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'source' => 'runtime',
        ], $details);

        return $this->publish(self::STREAM_RUNTIME, $payload);
    }

    /**
     * 发布内存更新
     * (用户品味、Graph 节点变化)
     */
    public function publishMemoryUpdate(string $userId, string $updateType, array $data = []): string
    {
        $payload = array_merge([
            'user_id' => $userId,
            'update_type' => $updateType,
            'timestamp' => now()->toIso8601String(),
            'source' => 'memory',
        ], $data);

        return $this->publish(self::STREAM_MEMORY, $payload);
    }

    /**
     * 发布推荐结果
     * (Outfit 推荐、趋势信号、排序结果)
     */
    public function publishRecommendation(
        string $userId,
        string $recommendationType,
        array $items,
        float $confidence,
        array $metadata = []
    ): string {
        $payload = array_merge([
            'recommendation_id' => uniqid('rec_', true),
            'user_id' => $userId,
            'type' => $recommendationType,
            'items' => $items,
            'confidence' => $confidence,
            'timestamp' => now()->toIso8601String(),
            'source' => 'recommendation',
        ], $metadata);

        return $this->publish(self::STREAM_RECOMMENDATION, $payload);
    }

    /**
     * 发布遥测数据
     * (Agent 执行时间、API 调用计数、Error Rate)
     */
    public function publishTelemetry(string $component, array $metrics = []): string
    {
        $payload = array_merge([
            'component' => $component,
            'timestamp' => now()->toIso8601String(),
            'source' => 'telemetry',
        ], $metrics);

        return $this->publish(self::STREAM_TELEMETRY, $payload);
    }

    /**
     * 发布工作流事件
     * (Workflow 开始、完成、失败)
     */
    public function publishWorkflowEvent(
        string $workflowId,
        string $event,
        array $data = []
    ): string {
        $payload = array_merge([
            'workflow_id' => $workflowId,
            'workflow_event' => $event,
            'timestamp' => now()->toIso8601String(),
            'source' => 'workflow',
        ], $data);

        return $this->publish(self::STREAM_WORKFLOW, $payload);
    }

    /**
     * 发布 Graph 变化
     * (节点创建、关系添加、权重更新)
     */
    public function publishGraphUpdate(
        string $updateType,
        array $entities,
        array $metadata = []
    ): string {
        $payload = array_merge([
            'update_type' => $updateType,
            'entities' => $entities,
            'timestamp' => now()->toIso8601String(),
            'source' => 'graph',
        ], $metadata);

        return $this->publish(self::STREAM_GRAPH, $payload);
    }

    /**
     * 发布 Embedding 操作
     * (新 embedding、相似度搜索)
     */
    public function publishEmbeddingEvent(
        string $entityType,
        string $entityId,
        array $vector,
        array $metadata = []
    ): string {
        $payload = array_merge([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'vector' => $vector,
            'timestamp' => now()->toIso8601String(),
            'source' => 'embedding',
        ], $metadata);

        return $this->publish(self::STREAM_EMBEDDING, $payload);
    }

    /**
     * 通用发布方法
     */
    protected function publish(string $stream, array $payload): string
    {
        try {
            $connection = Redis::connection($this->redisConnection);
            
            // 转换 array 为字符串用于 Redis XADD
            $flattenedPayload = [];
            $this->flattenArray($payload, $flattenedPayload);

            $messageId = $connection->xadd(
                $stream,
                '*',
                ...$flattenedPayload
            );

            // 维持流的最大长度
            $connection->xtrim($stream, 'MAXLEN', '~', $this->maxStreamLength);

            Log::debug('[RedisStreamsBus] Message published', [
                'stream' => $stream,
                'message_id' => $messageId,
            ]);

            return $messageId;

        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Publish failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * 读取 Stream 消息（用于 Consumer）
     */
    public function readStream(
        string $stream,
        string $lastId = '0-0',
        int $count = 10,
        ?int $block = null
    ): array {
        try {
            $connection = Redis::connection($this->redisConnection);
            
            $startId = $lastId ?: '0-0';
            
            $readArgs = [
                'streams' => [$stream => $startId],
                'count' => $count,
            ];

            if (!is_null($block)) {
                $readArgs['block'] = $block;
            }

            $messages = $connection->xread($readArgs);

            if (!$messages || !isset($messages[0])) {
                return [];
            }

            $result = [];
            foreach ($messages[0][1] as $messageId => $data) {
                $result[] = [
                    'id' => $messageId,
                    'data' => $this->unflattenArray($data),
                ];
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Read failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    public function readLatestStream(string $stream, int $count = 20): array
    {
        try {
            $connection = Redis::connection($this->redisConnection);
            $messages = $connection->xrevrange($stream, '+', '-', 'COUNT', $count);

            if (!$messages) {
                return [];
            }

            $result = [];
            foreach ($messages as $messageId => $data) {
                $result[] = [
                    'id' => $messageId,
                    'data' => $this->unflattenArray($data),
                ];
            }

            return array_reverse($result);
        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Read latest failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return $this->readStream($stream, '0-0', $count, null);
        }
    }

    /**
     * 以 Consumer Group 的方式读取
     */
    public function readAsConsumer(
        string $stream,
        string $consumer = null,
        int $count = 10
    ): array {
        if (!$consumer) {
            $consumer = 'consumer_' . uniqid();
        }

        try {
            $connection = Redis::connection($this->redisConnection);
            $this->ensureConsumerGroupExists($stream);

            $messages = $connection->xreadgroup([
                'group' => $this->consumerGroup,
                'consumer' => $consumer,
                'streams' => [$stream => '>'],
                'count' => $count,
                'block' => 5000,
            ]);

            if (!$messages || !isset($messages[0])) {
                $claimed = $this->claimPendingMessages($stream, $consumer, 120000, $count);
                return $claimed;
            }

            $result = [];
            foreach ($messages[0][1] as $messageId => $data) {
                $result[] = [
                    'id' => $messageId,
                    'data' => $this->unflattenArray($data),
                ];
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Consumer read failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Ensure the consumer group exists for the given stream.
     */
    public function ensureConsumerGroupExists(string $stream): bool
    {
        try {
            $connection = Redis::connection($this->redisConnection);
            $connection->xinfo('groups', $stream);
            return true;
        } catch (\Exception $e) {
            try {
                $connection = Redis::connection($this->redisConnection);
                $connection->xgroup('create', $stream, $this->consumerGroup, '$', 'MKSTREAM');
                Log::info('[RedisStreamsBus] Created consumer group on demand', [
                    'stream' => $stream,
                    'group' => $this->consumerGroup,
                ]);
                return true;
            } catch (\Exception $inner) {
                Log::warning('[RedisStreamsBus] Failed to ensure consumer group exists', [
                    'stream' => $stream,
                    'error' => $inner->getMessage(),
                ]);
                return false;
            }
        }
    }

    public function claimPendingMessages(string $stream, string $consumer, int $idleMs = 60000, int $count = 10): array
    {
        try {
            $connection = Redis::connection($this->redisConnection);
            $pending = $connection->xpending($stream, $this->consumerGroup, '-', '+', $count);
            if (!$pending) {
                return [];
            }

            $messageIds = [];
            foreach ($pending as $entry) {
                if (isset($entry[2]) && $entry[2] >= $idleMs) {
                    $messageIds[] = $entry[0];
                }
            }

            if (empty($messageIds)) {
                return [];
            }

            $claimed = $connection->xclaim($stream, $this->consumerGroup, $consumer, $idleMs, $messageIds);
            $result = [];
            foreach ($claimed as $messageId => $data) {
                $result[] = [
                    'id' => $messageId,
                    'data' => $this->unflattenArray($data),
                ];
            }

            Log::info('[RedisStreamsBus] Claimed pending messages', [
                'stream' => $stream,
                'consumer' => $consumer,
                'claimed' => count($result),
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Claim pending failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 确认消息（已处理）
     */
    public function acknowledgeMessage(string $stream, string $messageId, string $consumer = null): bool
    {
        if (!$consumer) {
            $consumer = 'consumer_default';
        }

        try {
            $connection = Redis::connection($this->redisConnection);
            $connection->xack($stream, $this->consumerGroup, $messageId);
            return true;
        } catch (\Exception $e) {
            Log::error('[RedisStreamsBus] Acknowledge failed', [
                'stream' => $stream,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 获取流统计信息
     */
    public function getStreamInfo(string $stream): array
    {
        try {
            $connection = Redis::connection($this->redisConnection);
            $info = $connection->xinfo('stream', $stream);

            return [
                'stream' => $stream,
                'length' => $info['length'],
                'radix_tree_keys' => $info['radix-tree-keys'] ?? 0,
                'radix_tree_nodes' => $info['radix-tree-nodes'] ?? 0,
                'groups' => $info['groups'],
                'last_generated_id' => $info['last-generated-id'],
            ];

        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * 获取所有 Stream 的统计信息
     */
    public function getAllStreamsInfo(): array
    {
        $streams = [
            self::STREAM_EVENTS,
            self::STREAM_RUNTIME,
            self::STREAM_MEMORY,
            self::STREAM_RECOMMENDATION,
            self::STREAM_TELEMETRY,
            self::STREAM_WORKFLOW,
            self::STREAM_GRAPH,
            self::STREAM_EMBEDDING,
        ];

        $result = [];
        foreach ($streams as $stream) {
            $result[$stream] = $this->getStreamInfo($stream);
        }

        return $result;
    }

    /**
     * 展平数组用于 Redis XADD
     */
    protected function flattenArray(array $array, array &$result, string $prefix = ''): void
    {
        foreach ($array as $key => $value) {
            $newKey = $prefix ? "{$prefix}_{$key}" : $key;
            
            if (is_array($value)) {
                $this->flattenArray($value, $result, $newKey);
            } else {
                $result[$newKey] = (string)$value;
            }
        }
    }

    /**
     * 反展平数组从 Redis 读取
     */
    protected function unflattenArray(array $data): array
    {
        $result = [];
        
        foreach ($data as $key => $value) {
            $keys = explode('_', $key);
            $current = &$result;
            
            foreach ($keys as $k) {
                if (!isset($current[$k])) {
                    $current[$k] = [];
                }
                $current = &$current[$k];
            }
            
            $current = $value;
        }
        
        return $result;
    }

    public static function make(): self
    {
        return new self();
    }
}
