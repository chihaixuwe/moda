<?php

namespace App\AI\Core;

use App\AI\Procurement\ProcurementDecisionEngine;
use App\AI\Procurement\ProcurementContext;
use App\AI\EventBus\AIEventBus;
use App\AI\Actions\ActionIntentBuilder;
use App\AI\Actions\ActionExecutor;
use App\AI\Learning\LearningEngine;
use App\AI\Reality\Core\RealityKernel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutonomousCompanyKernel
{
    public const MODE_OBSERVE = 'observe';
    public const MODE_ASSIST = 'assist';
    public const MODE_AUTONOMOUS = 'autonomous';

    protected string $kernelId;
    protected string $mode;
    protected StateBuilder $stateBuilder;
    protected ProcurementDecisionEngine $procurementEngine;
    protected ActionIntentBuilder $intentBuilder;
    protected ActionExecutor $executor;
    protected LearningEngine $learningEngine;
    protected ?AIEventBus $eventBus;
    protected RealityKernel $realityKernel;
    protected array $config;
    protected array $metadata;
    protected int $tickCount;
    protected array $previousDecision;

    public function __construct(
        StateBuilder $stateBuilder = null,
        ProcurementDecisionEngine $procurementEngine = null,
        ActionIntentBuilder $intentBuilder = null,
        ActionExecutor $executor = null,
        LearningEngine $learningEngine = null,
        AIEventBus $eventBus = null,
        RealityKernel $realityKernel = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('autonomous_company_', true);
        $this->mode = $config['mode'] ?? self::MODE_OBSERVE;
        $this->stateBuilder = $stateBuilder ?? StateBuilder::make();
        $this->procurementEngine = $procurementEngine ?? ProcurementDecisionEngine::make();
        $this->intentBuilder = $intentBuilder ?? ActionIntentBuilder::make();
        $this->executor = $executor ?? ActionExecutor::make();
        $this->learningEngine = $learningEngine ?? LearningEngine::make();
        $this->eventBus = $eventBus;
        $this->realityKernel = $realityKernel ?? RealityKernel::make();
        $this->config = array_merge([
            'tick_interval' => 3600,
            'max_executions_per_tick' => 10,
            'enable_reality' => true,
        ], $config);
        $this->metadata = [];
        $this->tickCount = 0;
        $this->previousDecision = [];
    }

    public static function make(
        StateBuilder $stateBuilder = null,
        ProcurementDecisionEngine $procurementEngine = null,
        ActionIntentBuilder $intentBuilder = null,
        ActionExecutor $executor = null,
        LearningEngine $learningEngine = null,
        AIEventBus $eventBus = null,
        RealityKernel $realityKernel = null,
        array $config = []
    ): self {
        return new self(
            $stateBuilder,
            $procurementEngine,
            $intentBuilder,
            $executor,
            $learningEngine,
            $eventBus,
            $realityKernel,
            $config
        );
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;
        return $this;
    }

    public function isObserveMode(): bool
    {
        return $this->mode === self::MODE_OBSERVE;
    }

    public function isAssistMode(): bool
    {
        return $this->mode === self::MODE_ASSIST;
    }

    public function isAutonomousMode(): bool
    {
        return $this->mode === self::MODE_AUTONOMOUS;
    }

    public function getStateBuilder(): StateBuilder
    {
        return $this->stateBuilder;
    }

    public function getProcurementEngine(): ProcurementDecisionEngine
    {
        return $this->procurementEngine;
    }

    public function getLearningEngine(): LearningEngine
    {
        return $this->learningEngine;
    }

    public function getRealityKernel(): RealityKernel
    {
        return $this->realityKernel;
    }

    public function getConfig(): array
    {
        return $this->config;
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

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function getTickCount(): int
    {
        return $this->tickCount;
    }

    public function tick(array $signals = []): array
    {
        $this->tickCount++;

        Log::info("[AutonomousCompanyKernel] Starting tick #{$this->tickCount}", [
            'kernel_id' => $this->kernelId,
            'mode' => $this->mode,
        ]);

        $tickResult = [
            'tick_id' => uniqid('tick_', true),
            'tick_number' => $this->tickCount,
            'mode' => $this->mode,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            if ($this->config['enable_reality']) {
                $tickResult['reality'] = $this->realityKernel->tick($this->previousDecision);
            }

            $state = $this->stateBuilder->build($signals);
            $tickResult['state'] = $state->toArray();

            $procurementContext = $this->createProcurementContext($state, $signals);
            $decision = $this->procurementEngine->decide($procurementContext);
            $tickResult['decision'] = $decision;
            $this->previousDecision = $decision;

            if ($this->shouldExecute($decision, $state)) {
                $intent = $this->intentBuilder->fromDecision($decision);
                $tickResult['intent'] = $intent->toArray();

                if ($this->isAutonomousMode()) {
                    $executionResult = $this->executor->executeIntent($intent);
                    $tickResult['execution'] = $executionResult;

                    if ($this->config['enable_reality'] && isset($decision['purchase_order'])) {
                        $tickResult['reality_execution'] = $this->realityKernel->executeOrder($decision['purchase_order']);
                    }
                } else {
                    $tickResult['execution'] = ['mode' => $this->mode, 'note' => 'Execution delayed - requires human approval'];
                }
            } else {
                $tickResult['execution'] = ['skipped' => true, 'reason' => 'No action required'];
            }

            if (isset($decision) && isset($tickResult['execution'])) {
                $learningRecord = $this->learningEngine->record($decision, $tickResult['execution']);
                $tickResult['learning_record'] = $learningRecord;
            }

            $learningInsights = $this->learningEngine->learn();
            $tickResult['learning_insights'] = $learningInsights;

            $tickResult['success'] = true;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[AutonomousCompanyKernel] Tick failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $tickResult['success'] = false;
            $tickResult['error'] = $e->getMessage();
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->metadata['last_tick'] = $tickResult;

        Log::info("[AutonomousCompanyKernel] Tick #{$this->tickCount} complete", [
            'success' => $tickResult['success'] ?? false,
        ]);

        return $tickResult;
    }

    protected function createProcurementContext(CompanyState $state, array $signals): ProcurementContext
    {
        return ProcurementContext::make([
            'product_id' => $signals['product_id'] ?? 'PROD_DEFAULT',
            'product_name' => $signals['product_name'] ?? 'Default Product',
            'sku' => $signals['sku'] ?? 'SKU_DEFAULT',
            'current_stock' => $signals['current_stock'] ?? 100,
            'daily_sales' => $signals['daily_sales'] ?? 10,
            'safety_stock' => $signals['safety_stock'] ?? 200,
            'reorder_point' => $signals['reorder_point'] ?? 400,
            'cash_available' => $state->getCashFlow(),
            'unit_cost' => $signals['unit_cost'] ?? 30,
            'selling_price' => $signals['selling_price'] ?? 59.99,
            'historical_sales' => $signals['historical_sales'] ?? [],
            'supplier_options' => $signals['supplier_options'] ?? [],
            'market_signals' => $signals['market_signals'] ?? [],
        ]);
    }

    protected function shouldExecute(array $decision, CompanyState $state): bool
    {
        if (!$decision['should_purchase'] ?? false) {
            return false;
        }

        if ($state->isCritical() && !$this->isAutonomousMode()) {
            return false;
        }

        if ($state->isRiskMode() && $this->isObserveMode()) {
            return false;
        }

        return true;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'mode' => $this->mode,
            'tick_count' => $this->tickCount,
            'config' => $this->config,
            'metadata' => $this->metadata,
            'reality_kernel' => $this->realityKernel->toArray(),
        ];
    }

    public function toText(): string
    {
        $modeIcon = $this->isObserveMode() ? '🟢' : ($this->isAssistMode() ? '🟡' : '🔴');

        $text = "【Autonomous Company Kernel】\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Mode: {$modeIcon} {$this->mode}\n";
        $text .= "Tick Count: {$this->tickCount}\n";
        $text .= "Tick Interval: {$this->config['tick_interval']}s\n";
        $text .= "Max Executions/Tick: {$this->config['max_executions_per_tick']}\n";
        $text .= "Reality Enabled: " . ($this->config['enable_reality'] ? 'Yes' : 'No') . "\n";
        $text .= "\n--- Reality Layer ---\n";
        $text .= $this->realityKernel->toText();

        return $text;
    }
}
