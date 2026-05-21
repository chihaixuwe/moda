<?php

namespace App\AI\Browser;

use App\AI\Actions\ActionIntent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class BrowserAIPlanner
{
    protected PageStrategyEngine $strategyEngine;
    protected FlowGraphBuilder $flowBuilder;
    protected BrowserExecutionGuard $executionGuard;
    protected string $planId;
    protected Collection $commandList;
    protected array $metadata;

    public function __construct(
        PageStrategyEngine $strategyEngine,
        FlowGraphBuilder $flowBuilder,
        BrowserExecutionGuard $executionGuard
    ) {
        $this->planId = uniqid('browser_plan_', true);
        $this->strategyEngine = $strategyEngine;
        $this->flowBuilder = $flowBuilder;
        $this->executionGuard = $executionGuard;
        $this->commandList = new Collection();
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self(
            PageStrategyEngine::make(),
            FlowGraphBuilder::make(),
            BrowserExecutionGuard::make()
        );
    }

    public function getPlanId(): string
    {
        return $this->planId;
    }

    public function getStrategyEngine(): PageStrategyEngine
    {
        return $this->strategyEngine;
    }

    public function getFlowBuilder(): FlowGraphBuilder
    {
        return $this->flowBuilder;
    }

    public function getExecutionGuard(): BrowserExecutionGuard
    {
        return $this->executionGuard;
    }

    public function getCommandList(): Collection
    {
        return $this->commandList;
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

    public function plan(ActionIntent $intent): array
    {
        $this->planId = uniqid('browser_plan_', true);
        $this->commandList = new Collection();
        $this->metadata = [];

        Log::info("[BrowserAIPlanner] Starting plan", [
            'plan_id' => $this->planId,
            'intent_id' => $intent->getIntentId(),
            'intent_type' => $intent->getType(),
        ]);

        $intentType = $intent->getType();
        $payload = $intent->getPayload();

        $this->metadata['intent_id'] = $intent->getIntentId();
        $this->metadata['intent_type'] = $intentType;
        $this->metadata['payload'] = $payload;

        $strategy = $this->strategyEngine->determineStrategy($intentType, $payload);

        $this->metadata['strategy'] = $strategy;

        $commands = $this->generateCommands($strategy, $payload);

        $this->commandList = Collection::make($commands);

        $this->metadata['command_count'] = $this->commandList->count();

        $flowGraph = $this->flowBuilder->build($this->commandList);

        $this->metadata['flow_graph'] = $flowGraph;

        $guardResult = $this->executionGuard->check($this->commandList, $intent);

        $this->metadata['guard_result'] = $guardResult;

        if (!$guardResult['allowed']) {
            throw new \Exception("Browser plan rejected by guard: " . ($guardResult['reason'] ?? 'Unknown reason'));
        }

        Log::info("[BrowserAIPlanner] Plan complete", [
            'plan_id' => $this->planId,
            'command_count' => $this->commandList->count(),
        ]);

        return [
            'plan_id' => $this->planId,
            'intent_id' => $intent->getIntentId(),
            'intent_type' => $intentType,
            'strategy' => $strategy,
            'command_list' => $this->commandList->toArray(),
            'flow_graph' => $flowGraph,
            'guard_result' => $guardResult,
            'metadata' => $this->metadata,
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function generateCommands(array $strategy, array $payload): array
    {
        $commands = [];
        $strategyType = $strategy['type'] ?? 'unknown';

        Log::info("[BrowserAIPlanner] Generating commands", [
            'strategy_type' => $strategyType,
        ]);

        switch ($strategyType) {
            case 'purchase.create_order':
                $commands = $this->generatePurchaseOrderCommands($payload);
                break;
            case 'inventory.check_stock':
                $commands = $this->generateCheckStockCommands($payload);
                break;
            case 'supplier.login':
                $commands = $this->generateLoginCommands($payload);
                break;
            case 'product.search':
                $commands = $this->generateSearchCommands($payload);
                break;
            default:
                $commands = $this->generateDefaultCommands($payload);
        }

        return $commands;
    }

    protected function generatePurchaseOrderCommands(array $payload): array
    {
        $commands = [];

        $commands[] = BrowserCommand::navigate('https://supplier.example.com/login');
        $commands[] = BrowserCommand::waitForSelector('#username', 30);
        $commands[] = BrowserCommand::type('#username', 'myusername');
        $commands[] = BrowserCommand::type('#password', 'mypassword');
        $commands[] = BrowserCommand::click('#login-button');
        $commands[] = BrowserCommand::wait(3);

        $productName = $payload['product_name'] ?? $payload['product'] ?? 'product';
        $commands[] = BrowserCommand::type('#search-input', $productName);
        $commands[] = BrowserCommand::click('#search-button');
        $commands[] = BrowserCommand::waitForSelector('.product-card', 30);

        $commands[] = BrowserCommand::click('.product-card:first-child');
        $commands[] = BrowserCommand::wait(2);

        $quantity = $payload['quantity'] ?? 100;
        $commands[] = BrowserCommand::type('#quantity-input', (string) $quantity);

        $commands[] = BrowserCommand::click('#add-to-cart');
        $commands[] = BrowserCommand::wait(1);

        $commands[] = BrowserCommand::click('#checkout-button');
        $commands[] = BrowserCommand::waitForSelector('#submit-order', 30);

        $commands[] = BrowserCommand::click('#submit-order');
        $commands[] = BrowserCommand::wait(5);

        $commands[] = BrowserCommand::extract('#order-number', 'text');

        return $commands;
    }

    protected function generateCheckStockCommands(array $payload): array
    {
        $commands = [];

        $commands[] = BrowserCommand::navigate('https://supplier.example.com/inventory');
        $commands[] = BrowserCommand::waitForSelector('#inventory-search', 30);

        $productName = $payload['product_name'] ?? $payload['product'] ?? 'product';
        $commands[] = BrowserCommand::type('#inventory-search', $productName);
        $commands[] = BrowserCommand::click('#search-inventory');
        $commands[] = BrowserCommand::waitForSelector('.stock-row', 30);

        $commands[] = BrowserCommand::extract('.stock-row .stock-quantity', 'text');

        return $commands;
    }

    protected function generateLoginCommands(array $payload): array
    {
        $commands = [];

        $commands[] = BrowserCommand::navigate('https://supplier.example.com/login');
        $commands[] = BrowserCommand::waitForSelector('#username', 30);

        $username = $payload['username'] ?? 'myusername';
        $password = $payload['password'] ?? 'mypassword';

        $commands[] = BrowserCommand::type('#username', $username);
        $commands[] = BrowserCommand::type('#password', $password);
        $commands[] = BrowserCommand::click('#login-button');
        $commands[] = BrowserCommand::wait(3);

        return $commands;
    }

    protected function generateSearchCommands(array $payload): array
    {
        $commands = [];

        $commands[] = BrowserCommand::navigate('https://supplier.example.com/products');
        $commands[] = BrowserCommand::waitForSelector('#search-input', 30);

        $query = $payload['query'] ?? $payload['product'] ?? 'product';
        $commands[] = BrowserCommand::type('#search-input', $query);
        $commands[] = BrowserCommand::click('#search-button');
        $commands[] = BrowserCommand::waitForSelector('.product-card', 30);

        $commands[] = BrowserCommand::extract('.product-card', 'html', true);

        return $commands;
    }

    protected function generateDefaultCommands(array $payload): array
    {
        $commands = [];

        $commands[] = BrowserCommand::navigate('https://supplier.example.com');
        $commands[] = BrowserCommand::wait(2);

        return $commands;
    }

    public function toArray(): array
    {
        return [
            'plan_id' => $this->planId,
            'command_count' => $this->commandList->count(),
            'command_list' => $this->commandList->map(fn($c) => $c->toArray())->toArray(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Browser AI Planner】\n";
        $text .= "Plan ID: {$this->planId}\n";
        $text .= "Command count: {$this->commandList->count()}\n";

        if ($this->commandList->count() > 0) {
            $text .= "\nCommand list:\n";
            foreach ($this->commandList as $index => $command) {
                $num = $index + 1;
                $type = $command->getType();
                $text .= "  {$num}. {$type}\n";
            }
        }

        return $text;
    }
}
