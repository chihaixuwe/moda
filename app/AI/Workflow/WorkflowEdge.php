<?php

namespace App\AI\Workflow;

use Illuminate\Support\Facades\Log;

class WorkflowEdge
{
    public const CONDITION_ALWAYS = 'always';
    public const CONDITION_SUCCESS = 'success';
    public const CONDITION_FAILURE = 'failure';
    public const CONDITION_CUSTOM = 'custom';
    
    protected string $id;
    protected string $fromNodeId;
    protected string $toNodeId;
    protected string $condition;
    protected $customCondition;
    protected int $priority;
    
    public function __construct(
        string $fromNodeId,
        string $toNodeId,
        string $condition = self::CONDITION_ALWAYS,
        ?callable $customCondition = null,
        int $priority = 0
    ) {
        $this->id = uniqid('edge_', true);
        $this->fromNodeId = $fromNodeId;
        $this->toNodeId = $toNodeId;
        $this->condition = $condition;
        $this->customCondition = $customCondition;
        $this->priority = $priority;
        
        Log::debug('[WorkflowEdge] Created', [
            'from' => $fromNodeId,
            'to' => $toNodeId,
            'condition' => $condition,
        ]);
    }
    
    public function getId(): string
    {
        return $this->id;
    }
    
    public function getFromNodeId(): string
    {
        return $this->fromNodeId;
    }
    
    public function getToNodeId(): string
    {
        return $this->toNodeId;
    }
    
    public function getCondition(): string
    {
        return $this->condition;
    }
    
    public function getPriority(): int
    {
        return $this->priority;
    }

    public function setPriority(int $priority): self
    {
        $this->priority = $priority;
        return $this;
    }
    
    public function shouldFollow(WorkflowState $state, array $nodeResult): bool
    {
        switch ($this->condition) {
            case self::CONDITION_ALWAYS:
                return true;
                
            case self::CONDITION_SUCCESS:
                return $nodeResult['success'] ?? true;
                
            case self::CONDITION_FAILURE:
                return !($nodeResult['success'] ?? true);
                
            case self::CONDITION_CUSTOM:
                if ($this->customCondition !== null) {
                    return call_user_func($this->customCondition, $state, $nodeResult);
                }
                return true;
                
            default:
                return true;
        }
    }
    
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'from_node_id' => $this->fromNodeId,
            'to_node_id' => $this->toNodeId,
            'condition' => $this->condition,
            'priority' => $this->priority,
        ];
    }
    
    public static function always(string $fromNodeId, string $toNodeId, int $priority = 0): self
    {
        return new self($fromNodeId, $toNodeId, self::CONDITION_ALWAYS, null, $priority);
    }
    
    public static function onSuccess(string $fromNodeId, string $toNodeId, int $priority = 0): self
    {
        return new self($fromNodeId, $toNodeId, self::CONDITION_SUCCESS, null, $priority);
    }
    
    public static function onFailure(string $fromNodeId, string $toNodeId, int $priority = 0): self
    {
        return new self($fromNodeId, $toNodeId, self::CONDITION_FAILURE, null, $priority);
    }
    
    public static function custom(
        string $fromNodeId,
        string $toNodeId,
        callable $condition,
        int $priority = 0
    ): self {
        return new self($fromNodeId, $toNodeId, self::CONDITION_CUSTOM, $condition, $priority);
    }
}
