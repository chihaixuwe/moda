<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealitySyncEngine
{
    protected string $engineId;
    protected ?RealityExecutionKernel $executionKernel;
    protected ?ERPIntegrationMatrix $integrationMatrix;
    protected array $syncHistory;
    protected array $systemConnectors;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('reality_sync_', true);
        $this->config = array_merge([
            'sync_batch_size' => 5,
            'retry_delay_seconds' => 2,
            'max_retries' => 2,
        ], $config);
        $this->executionKernel = null;
        $this->integrationMatrix = null;
        $this->syncHistory = [];
        $this->systemConnectors = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function attachExecutionKernel(RealityExecutionKernel $kernel): self
    {
        $this->executionKernel = $kernel;
        return $this;
    }

    public function attachIntegrationMatrix(ERPIntegrationMatrix $matrix): self
    {
        $this->integrationMatrix = $matrix;
        return $this;
    }

    public function registerSystemConnector(string $system, callable $connector): self
    {
        $this->systemConnectors[$system] = $connector;
        return $this;
    }

    public function syncRealityState(array $state, array $context = []): array
    {
        Log::info('[RealitySyncEngine] Synchronizing reality state', [
            'engine_id' => $this->engineId,
            'context' => $context,
        ]);

        $systems = [
            RealityExecutionKernel::SYSTEM_ERP,
            RealityExecutionKernel::SYSTEM_PAYMENT,
            RealityExecutionKernel::SYSTEM_BANKING,
            RealityExecutionKernel::SYSTEM_SUPPLY_CHAIN,
            RealityExecutionKernel::SYSTEM_FINANCIAL,
            RealityExecutionKernel::SYSTEM_MARKET,
            RealityExecutionKernel::SYSTEM_BROWSER,
        ];

        $results = [];
        foreach ($systems as $system) {
            $payload = [
                'state' => $state,
                'context' => $context,
                'system' => $system,
            ];
            $results[$system] = $this->syncSystem($system, $payload);
        }

        $record = [
            'sync_id' => uniqid('sync_', true),
            'engine_id' => $this->engineId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'results' => $results,
        ];

        $this->syncHistory[] = $record;
        $this->trimHistory();

        return $record;
    }

    protected function syncSystem(string $system, array $payload): array
    {
        Log::debug('[RealitySyncEngine] Syncing system', [
            'engine_id' => $this->engineId,
            'system' => $system,
        ]);

        if (isset($this->systemConnectors[$system])) {
            return call_user_func($this->systemConnectors[$system], $payload);
        }

        if ($this->integrationMatrix && $this->integrationMatrix->getConnector($system)) {
            return $this->integrationMatrix->execute($system, 'sync', $payload);
        }

        if ($this->executionKernel) {
            $command = $this->executionKernel->queueCommand($system, 'sync', $payload);
            if (!isset($command['command_id'])) {
                return [
                    'status' => 'error',
                    'error' => 'Failed to queue sync command',
                    'system' => $system,
                    'details' => $command,
                ];
            }

            return $this->executionKernel->executeCommand($command['command_id']);
        }

        return [
            'status' => 'error',
            'error' => 'No sync path available for system',
            'system' => $system,
        ];
    }

    public function getSyncHistory(): array
    {
        return $this->syncHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'sync_count' => count($this->syncHistory),
            'systems' => array_keys($this->systemConnectors),
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality Sync Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Sync Records: " . count($this->syncHistory) . "\n";
        $text .= "Registered Connectors: " . implode(', ', array_keys($this->systemConnectors)) . "\n";
        $text .= "Purpose: 同步元文明状态到 ERP、支付、银行、供应链、金融、市场与浏览器代理。\n";

        return $text;
    }

    protected function trimHistory(): void
    {
        if (count($this->syncHistory) <= $this->config['sync_batch_size']) {
            return;
        }

        $this->syncHistory = array_slice($this->syncHistory, -$this->config['sync_batch_size']);
    }
}
