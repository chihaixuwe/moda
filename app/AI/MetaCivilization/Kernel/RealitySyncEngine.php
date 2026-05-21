<?php

namespace App\AI\MetaCivilization\Kernel;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealitySyncEngine
{
    protected string $engineId;
    protected array $connectors;
    protected array $syncHistory;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('kernel_reality_sync_', true);
        $this->config = array_merge([
            'retry_attempts' => 2,
            'default_systems' => ['erp', 'banking', 'payment', 'supply_chain', 'market', 'browser', 'api'],
        ], $config);
        $this->connectors = [];
        $this->syncHistory = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function attachConnector(string $system, callable $connector): self
    {
        $this->connectors[$system] = $connector;
        return $this;
    }

    public function syncSimulationToReality(array $simulation, array $context = []): array
    {
        Log::info('[RealitySyncEngine] Starting simulation-to-reality sync', [
            'engine_id' => $this->engineId,
            'context' => $context,
        ]);

        $systems = empty($this->connectors) ? $this->config['default_systems'] : array_keys($this->connectors);
        $results = [];

        foreach ($systems as $system) {
            $payload = [
                'system' => $system,
                'simulation' => $simulation,
                'context' => $context,
            ];
            $results[$system] = $this->executeConnector($system, $payload);
        }

        $record = [
            'sync_id' => uniqid('kernel_sync_', true),
            'engine_id' => $this->engineId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'results' => $results,
        ];

        $this->syncHistory[] = $record;
        return $record;
    }

    protected function executeConnector(string $system, array $payload): array
    {
        if (!isset($this->connectors[$system])) {
            Log::warning('[RealitySyncEngine] No connector registered for system', ['system' => $system]);
            return [
                'status' => 'skipped',
                'system' => $system,
                'reason' => 'Connector not registered',
                'payload' => $payload,
            ];
        }

        try {
            $result = call_user_func($this->connectors[$system], $payload);
        } catch (\Throwable $e) {
            $result = [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }

        return [
            'status' => 'synced',
            'system' => $system,
            'result' => $result,
            'timestamp' => Carbon::now()->toDateTimeString(),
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
            'connectors' => array_keys($this->connectors),
            'sync_count' => count($this->syncHistory),
        ];
    }
}
