<?php

namespace App\AI\Workflow;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WorkflowNode
{
    public const TYPE_ACTION = 'action';
    public const TYPE_CONDITION = 'condition';
    public const TYPE_PARALLEL = 'parallel';
    public const TYPE_WAIT = 'wait';
    public const TYPE_SUBWORKFLOW = 'subworkflow';
    
    protected string $id;
    protected string $name;
    protected string $type;
    protected ?callable $handler;
    protected array $config;
    protected int $timeout;
    protected int $maxRetries;
    protected int $retryDelay;
    
    public function __construct(
        string $id,
        string $name,
        string $type = self::TYPE_ACTION,
        ?callable $handler = null,
        array $config = [],
        int $timeout = 300,
        int $maxRetries = 3,
        int $retryDelay = 1000
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->type = $type;
        $this->handler = $handler;
        $this->config = $config;
        $this->timeout = $timeout;
        $this->maxRetries = $maxRetries;
        $this->retryDelay = $retryDelay;
        
        Log::debug('[WorkflowNode] Created', [
            'node_id' => $id,
            'name' => $name,
            'type' => $type,
        ]);
    }
    
    public function getId(): string
    {
        return $this->id;
    }
    
    public function getName(): string
    {
        return $this->name;
    }
    
    public function getType(): string
    {
        return $this->type;
    }
    
    public function getConfig(): array
    {
        return $this->config;
    }
    
    public function getConfigValue(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }
    
    public function getTimeout(): int
    {
        return $this->timeout;
    }
    
    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }
    
    public function getRetryDelay(): int
    {
        return $this->retryDelay;
    }
    
    public function execute(WorkflowState $state): array
    {
        $startTime = microtime(true);
        
        Log::info('[WorkflowNode] Executing node', [
            'node_id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
        ]);
        
        try {
            if ($this->handler === null) {
                throw new \RuntimeException("No handler defined for node {$this->id}");
            }
            
            $result = call_user_func($this->handler, $state, $this);
            
            $endTime = microtime(true);
            
            Log::info('[WorkflowNode] Node executed successfully', [
                'node_id' => $this->id,
                'duration_ms' => round(($endTime - $startTime) * 1000, 2),
            ]);
            
            return [
                'success' => true,
                'node_id' => $this->id,
                'result' => $result,
                'duration_ms' => round(($endTime - $startTime) * 1000, 2),
            ];
        } catch (\Exception $e) {
            $endTime = microtime(true);
            
            Log::error('[WorkflowNode] Node execution failed', [
                'node_id' => $this->id,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'node_id' => $this->id,
                'error' => $e->getMessage(),
                'exception' => $e,
                'duration_ms' => round(($endTime - $startTime) * 1000, 2),
            ];
        }
    }
    
    public function evaluateCondition(WorkflowState $state): bool
    {
        if ($this->type !== self::TYPE_CONDITION) {
            return true;
        }
        
        $condition = $this->getConfigValue('condition');
        
        if (is_callable($condition)) {
            return call_user_func($condition, $state);
        }
        
        if (is_string($condition)) {
            $context = $state->getContext();
            $result = eval("return {$condition};");
            return (bool)$result;
        }
        
        return true;
    }
    
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'config' => $this->config,
            'timeout' => $this->timeout,
            'max_retries' => $this->maxRetries,
            'retry_delay' => $this->retryDelay,
        ];
    }
    
    public static function action(
        string $id,
        string $name,
        callable $handler,
        array $config = [],
        int $timeout = 300,
        int $maxRetries = 3
    ): self {
        return new self($id, $name, self::TYPE_ACTION, $handler, $config, $timeout, $maxRetries);
    }
    
    public static function condition(
        string $id,
        string $name,
        $condition,
        array $config = []
    ): self {
        $config['condition'] = $condition;
        return new self($id, $name, self::TYPE_CONDITION, null, $config);
    }
    
    public static function wait(
        string $id,
        string $name,
        int $durationMs,
        array $config = []
    ): self {
        $config['duration_ms'] = $durationMs;
        return new self($id, $name, self::TYPE_WAIT, null, $config);
    }
    
    public static function make(
        string $id,
        string $name,
        string $type = self::TYPE_ACTION,
        ?callable $handler = null,
        array $config = [],
        int $timeout = 300,
        int $maxRetries = 3
    ): self {
        return new self($id, $name, $type, $handler, $config, $timeout, $maxRetries);
    }
}
