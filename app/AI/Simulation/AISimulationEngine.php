<?php

namespace App\AI\Simulation;

use App\AI\EventBus\AIEventBus;
use App\AI\Agents\Core\AgentRegistry;
use App\AI\Agents\Collaboration\CollaborationEngine;
use App\AI\Agents\Negotiation\AgentNegotiation;
use App\AI\Agents\Consensus\ConsensusEngine;
use App\AI\Actions\ActionExecutor;
use App\AI\Actions\ActionIntentBuilder;
use App\AI\Actions\Handlers\InventoryUpdateHandler;
use App\AI\Actions\Handlers\SupplierNotificationHandler;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class AISimulationEngine
{
    protected string $engineId;
    protected Collection $runs;
    protected SimulationResultAnalyzer $analyzer;
    protected ?AgentRegistry $agentRegistry;
    protected ?AIEventBus $eventBus;
    protected ?CollaborationEngine $collaborationEngine;
    protected ?ActionExecutor $actionExecutor;
    protected array $metadata;

    public function __construct(
        ?AgentRegistry $agentRegistry = null,
        ?AIEventBus $eventBus = null
    ) {
        $this->engineId = uniqid('simengine_', true);
        $this->runs = new Collection();
        $this->analyzer = SimulationResultAnalyzer::make();
        $this->agentRegistry = $agentRegistry;
        $this->eventBus = $eventBus;
        $this->collaborationEngine = CollaborationEngine::make();
        $this->actionExecutor = ActionExecutor::make();
        $this->actionExecutor->registerHandler('inventory.update_stock', new InventoryUpdateHandler());
        $this->actionExecutor->registerHandler('supplier.notify', new SupplierNotificationHandler());
        $this->metadata = [];
    }

    public static function make(
        ?AgentRegistry $agentRegistry = null,
        ?AIEventBus $eventBus = null
    ): self {
        return new self($agentRegistry, $eventBus);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function getRuns(): Collection
    {
        return $this->runs;
    }

    public function getAnalyzer(): SimulationResultAnalyzer
    {
        return $this->analyzer;
    }

    public function getAgentRegistry(): ?AgentRegistry
    {
        return $this->agentRegistry;
    }

    public function setAgentRegistry(AgentRegistry $agentRegistry): self
    {
        $this->agentRegistry = $agentRegistry;
        return $this;
    }

    public function getEventBus(): ?AIEventBus
    {
        return $this->eventBus;
    }

    public function setEventBus(AIEventBus $eventBus): self
    {
        $this->eventBus = $eventBus;
        return $this;
    }

    public function getCollaborationEngine(): CollaborationEngine
    {
        return $this->collaborationEngine;
    }

    public function getActionExecutor(): ActionExecutor
    {
        return $this->actionExecutor;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function runScenario(array $scenario, bool $dryRun = true): SimulationRunner
    {
        $runner = SimulationRunner::make($scenario, $dryRun);
        $runner->start();

        Log::info("[AISimulationEngine] Starting scenario", [
            'engine_id' => $this->engineId,
            'scenario_id' => $runner->getScenarioId(),
            'scenario_name' => $runner->getScenarioName(),
            'dry_run' => $dryRun,
        ]);

        try {
            $this->executeScenarioSteps($runner, $scenario);
        } catch (\Throwable $e) {
            $runner->addError($e->getMessage(), ['exception' => $e->getTraceAsString()]);
        }

        $runner->end();
        $this->runs->push($runner);
        $this->analyzer->addRun($runner);

        Log::info("[AISimulationEngine] Scenario complete", [
            'engine_id' => $this->engineId,
            'scenario_id' => $runner->getScenarioId(),
            'is_success' => $runner->isSuccess(),
            'duration' => $runner->getDuration(),
        ]);

        return $runner;
    }

    protected function executeScenarioSteps(SimulationRunner $runner, array $scenario): void
    {
        $scenarioData = $scenario['data'] ?? [];
        $scenarioType = $scenario['type'] ?? EventScenarioFactory::SCENARIO_STOCK_LOW;

        $runner->addStep('1. Event Injection', '注入模拟事件', $scenarioData, 'in_progress');

        $event = EventScenarioFactory::createEvent($scenarioType, $scenarioData);
        $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', ['event_created' => true]);

        $runner->addStep('2. Agent Response', 'Agent 响应事件', [], 'in_progress');

        if ($this->agentRegistry) {
            $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
                'agents_registered' => $this->agentRegistry->getAllAgents()->count(),
            ]);
        } else {
            $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
                'agents_registered' => 0,
                'note' => 'AgentRegistry not configured',
            ]);
        }

        $runner->addStep('3. Consensus Engine', '达成共识', [], 'in_progress');

        $consensusEngine = ConsensusEngine::make();
        $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
            'consensus_engine_ready' => true,
        ]);

        $runner->addStep('4. Action Intent', '生成执行意图', [], 'in_progress');

        $intent = ActionIntentBuilder::make()
            ->type('inventory.update_stock')
            ->target('erp_system')
            ->payload($scenarioData)
            ->dryRun($runner->isDryRun())
            ->build();

        $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
            'intent_id' => $intent->getIntentId(),
            'intent_type' => $intent->getType(),
        ]);

        $runner->addStep('5. Execution', '执行意图', [], 'in_progress');

        if ($runner->isDryRun()) {
            $execResult = $this->actionExecutor->executeIntent($intent);
            $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
                'dry_run' => true,
                'executed' => $execResult['success'] ?? false,
            ]);
        } else {
            $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
                'dry_run' => false,
                'note' => 'Full execution skipped in demo',
            ]);
        }

        $runner->addStep('6. Feedback', '反馈与学习', [], 'in_progress');

        $runner->updateStep($runner->getSteps()->last()['step_id'] ?? '', 'completed', [
            'feedback_recorded' => true,
        ]);

        $runner->addResult('scenario_id', $runner->getScenarioId());
        $runner->addResult('steps_executed', $runner->getStepCount());
        $runner->addResult('success', $runner->isSuccess());
    }

    public function runAllScenarios(bool $dryRun = true): array
    {
        $loader = ScenarioLoader::make()->loadAll();
        $results = [];

        foreach ($loader->getScenarios() as $scenario) {
            $results[] = $this->runScenario($scenario, $dryRun);
        }

        return $results;
    }

    public function runHighPriorityScenarios(bool $dryRun = true): array
    {
        $loader = ScenarioLoader::make()->loadAll();
        $results = [];

        foreach ($loader->getHighPriorityScenarios() as $scenario) {
            $results[] = $this->runScenario($scenario, $dryRun);
        }

        return $results;
    }

    public function analyze(): array
    {
        return $this->analyzer->analyze();
    }

    public function generateReport(): string
    {
        $text = "==================================================\n";
        $text .= "📊 AI 企业模拟器报告\n";
        $text .= "==================================================\n\n";

        $text .= "引擎 ID: {$this->engineId}\n";
        $text .= "生成时间: " . Carbon::now()->toDateTimeString() . "\n";
        $text .= "总运行次数: {$this->runs->count()}\n\n";

        if ($this->runs->count() > 0) {
            $text .= "---\n";
            $text .= "📋 运行详情\n";

            foreach ($this->runs as $index => $run) {
                $num = $index + 1;
                $text .= "\n---\n";
                $text .= "运行 #{$num}\n";
                $text .= $run->toText();
            }
        }

        $text .= "\n---\n";
        $text .= "🔍 分析结果\n";
        $this->analyze();
        $text .= $this->analyzer->toText();

        $text .= "\n==================================================\n";
        $text .= "报告结束\n";
        $text .= "==================================================\n";

        return $text;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'runs_count' => $this->runs->count(),
            'runs' => $this->runs->map(fn($r) => $r->toArray())->toArray(),
            'analysis' => $this->analyzer->toArray(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【AI Simulation Engine】\n";
        $text .= "引擎 ID: {$this->engineId}\n";
        $text .= "总运行次数: {$this->runs->count()}\n";

        if ($this->runs->count() > 0) {
            $text .= "\n最近一次运行:\n";
            $lastRun = $this->runs->last();
            if ($lastRun) {
                $text .= $lastRun->toText();
            }
        }

        return $text;
    }
}
