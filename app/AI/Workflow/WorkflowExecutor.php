<?php

namespace App\AI\Workflow;

use App\AI\Realtime\RealtimeStateManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WorkflowExecutor
{
    protected WorkflowEngine $workflow;
    protected WorkflowState $state;
    protected ?RealtimeStateManager $realtimeManager;
    protected bool $running = false;
    
    public function __construct(
        WorkflowEngine $workflow,
        ?WorkflowState $state = null,
        ?RealtimeStateManager $realtimeManager = null
    ) {
        $this->workflow = $workflow;
        $this->state = $state ?? $workflow->createState();
        $this->realtimeManager = $realtimeManager;
        
        Log::info('[WorkflowExecutor] Initialized', [
            'workflow_id' => $workflow->getId(),
            'workflow_name' => $workflow->getName(),
        ]);
    }
    
    public function execute(): WorkflowState
    {
        $validation = $this->workflow->validate();
        
        if (!$validation['valid']) {
            $this->state->setStatus(WorkflowState::STATUS_FAILED);
            foreach ($validation['errors'] as $error) {
                $this->state->addError($error);
            }
            return $this->state;
        }
        
        $this->running = true;
        $this->state->setStatus(WorkflowState::STATUS_RUNNING);
        
        $currentNodeId = $this->workflow->getStartNodeId();
        
        $this->updateRealtimeState();
        
        Log::info('[WorkflowExecutor] Starting workflow execution', [
            'workflow_id' => $this->workflow->getId(),
            'start_node' => $currentNodeId,
        ]);
        
        while ($this->running && $currentNodeId !== null) {
            $node = $this->workflow->getNode($currentNodeId);
            
            if (!$node) {
                $this->state->addError("Node {$currentNodeId} not found");
                $this->state->setStatus(WorkflowState::STATUS_FAILED);
                break;
            }
            
            $this->state->setCurrentNodeId($currentNodeId);
            
            $nodeResult = $this->executeNode($node);
            
            $this->state->setNodeState($currentNodeId, $nodeResult);
            
            if (!$nodeResult['success']) {
                if ($this->state->canRetry()) {
                    $this->state->incrementRetryCount();
                    Log::warning('[WorkflowExecutor] Node failed, retrying', [
                        'node_id' => $currentNodeId,
                        'retry_count' => $this->state->getRetryCount(),
                    ]);
                    continue;
                } else {
                    $this->state->addError(
                        "Node {$currentNodeId} failed after {$this->state->getRetryCount()} retries",
                        ['error' => $nodeResult['error'] ?? 'Unknown error']
                    );
                    $this->state->setStatus(WorkflowState::STATUS_FAILED);
                    break;
                }
            }
            
            $this->state->setRetryCount(0);
            
            if ($this->workflow->isEndNode($currentNodeId)) {
                Log::info('[WorkflowExecutor] Reached end node', ['node_id' => $currentNodeId]);
                $this->state->setStatus(WorkflowState::STATUS_COMPLETED);
                break;
            }
            
            $nextNodes = $this->workflow->getNextNodes($currentNodeId, $this->state, $nodeResult);
            
            if (empty($nextNodes)) {
                Log::info('[WorkflowExecutor] No next nodes found, workflow complete', [
                    'node_id' => $currentNodeId,
                ]);
                $this->state->setStatus(WorkflowState::STATUS_COMPLETED);
                break;
            }
            
            if (count($nextNodes) === 1) {
                $currentNodeId = $nextNodes[0];
            } else {
                $this->executeParallel($nextNodes);
                break;
            }
            
            $this->updateRealtimeState();
        }
        
        $this->state->setCurrentNodeId(null);
        $this->running = false;
        $this->updateRealtimeState();
        
        Log::info('[WorkflowExecutor] Workflow execution finished', [
            'workflow_id' => $this->workflow->getId(),
            'status' => $this->state->getStatus(),
            'duration' => $this->state->getDuration(),
        ]);
        
        return $this->state;
    }
    
    protected function executeNode(WorkflowNode $node): array
    {
        Log::info('[WorkflowExecutor] Executing node', [
            'node_id' => $node->getId(),
            'node_name' => $node->getName(),
        ]);
        
        if ($node->getType() === WorkflowNode::TYPE_WAIT) {
            $durationMs = $node->getConfigValue('duration_ms', 1000);
            usleep($durationMs * 1000);
            
            return [
                'success' => true,
                'node_id' => $node->getId(),
                'waited_ms' => $durationMs,
            ];
        }
        
        if ($node->getType() === WorkflowNode::TYPE_CONDITION) {
            $result = $node->evaluateCondition($this->state);
            
            return [
                'success' => true,
                'node_id' => $node->getId(),
                'condition_result' => $result,
            ];
        }
        
        return $node->execute($this->state);
    }
    
    protected function executeParallel(array $nodeIds): void
    {
        Log::info('[WorkflowExecutor] Executing parallel nodes', [
            'node_ids' => $nodeIds,
        ]);
        
        $results = [];
        
        foreach ($nodeIds as $nodeId) {
            $node = $this->workflow->getNode($nodeId);
            if ($node) {
                $results[$nodeId] = $this->executeNode($node);
                $this->state->setNodeState($nodeId, $results[$nodeId]);
            }
        }
        
        $this->state->mergeContext(['parallel_results' => $results]);
        $this->state->setStatus(WorkflowState::STATUS_COMPLETED);
    }
    
    public function pause(): self
    {
        if ($this->state->isRunning()) {
            $this->running = false;
            $this->state->setStatus(WorkflowState::STATUS_PAUSED);
            $this->updateRealtimeState();
            
            Log::info('[WorkflowExecutor] Workflow paused', [
                'workflow_id' => $this->workflow->getId(),
            ]);
        }
        
        return $this;
    }
    
    public function resume(): WorkflowState
    {
        if ($this->state->isPaused()) {
            Log::info('[WorkflowExecutor] Resuming workflow', [
                'workflow_id' => $this->workflow->getId(),
            ]);
            
            return $this->execute();
        }
        
        return $this->state;
    }
    
    public function cancel(): self
    {
        $this->running = false;
        $this->state->setStatus(WorkflowState::STATUS_CANCELLED);
        $this->updateRealtimeState();
        
        Log::info('[WorkflowExecutor] Workflow cancelled', [
            'workflow_id' => $this->workflow->getId(),
        ]);
        
        return $this;
    }
    
    public function getState(): WorkflowState
    {
        return $this->state;
    }
    
    public function getWorkflow(): WorkflowEngine
    {
        return $this->workflow;
    }
    
    public function isRunning(): bool
    {
        return $this->running;
    }
    
    protected function updateRealtimeState(): void
    {
        if ($this->realtimeManager) {
            $this->realtimeManager->updateGenerationState(
                $this->workflow->getId(),
                $this->state->toArray()
            );
        }
    }
    
    public static function makeFashionCrawlWorkflow(): WorkflowEngine
    {
        $workflow = WorkflowEngine::make('Fashion Crawl Workflow');
        
        $workflow->addNode(WorkflowNode::action('crawl', 'Crawl Brand Data', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] Crawling brand data');
            $state->set('crawled_at', Carbon::now()->toDateTimeString());
            return ['status' => 'crawled'];
        }));
        
        $workflow->addNode(WorkflowNode::action('embedding', 'Generate Embeddings', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] Generating embeddings');
            $state->set('embedded', true);
            return ['status' => 'embedded'];
        }));
        
        $workflow->addNode(WorkflowNode::action('graph', 'Update Graph', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] Updating graph');
            $state->set('graph_updated', true);
            return ['status' => 'graph_updated'];
        }));
        
        $workflow->addNode(WorkflowNode::action('reasoning', 'AI Reasoning', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] AI reasoning');
            $state->set('reasoned', true);
            return ['status' => 'reasoned'];
        }));
        
        $workflow->addNode(WorkflowNode::action('design', 'Generate Design', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] Generating design');
            $state->set('design_generated', true);
            return ['status' => 'design_generated'];
        }));
        
        $workflow->addNode(WorkflowNode::action('3d', '3D Rendering', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] 3D rendering');
            $state->set('rendered', true);
            return ['status' => 'rendered'];
        }));
        
        $workflow->addNode(WorkflowNode::action('pos', 'Sync POS', function (WorkflowState $state, WorkflowNode $node) {
            Log::info('[FashionWorkflow] Syncing POS');
            $state->set('pos_synced', true);
            return ['status' => 'pos_synced'];
        }));
        
        $workflow->addEdges([
            WorkflowEdge::always('crawl', 'embedding'),
            WorkflowEdge::always('embedding', 'graph'),
            WorkflowEdge::always('graph', 'reasoning'),
            WorkflowEdge::always('reasoning', 'design'),
            WorkflowEdge::always('design', '3d'),
            WorkflowEdge::always('3d', 'pos'),
        ]);
        
        $workflow->addEndNode('pos');
        
        return $workflow;
    }
    
    public static function make(
        WorkflowEngine $workflow,
        ?WorkflowState $state = null,
        ?RealtimeStateManager $realtimeManager = null
    ): self {
        return new self($workflow, $state, $realtimeManager);
    }
}
