<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ERPIntegrationMatrix
{
    protected string $matrixId;
    protected array $connectors;
    protected array $integrationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->matrixId = uniqid('erp_matrix_', true);
        $this->connectors = $config['connectors'] ?? [];
        $this->integrationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getMatrixId(): string
    {
        return $this->matrixId;
    }

    public function registerConnector(string $system, callable $connector): self
    {
        $this->connectors[$system] = $connector;
        $this->updatedAt = Carbon::now();

        return $this;
    }

    public function execute(string $system, string $action, array $payload = []): array
    {
        Log::info('[ERPIntegrationMatrix] Executing ERP integration', [
            'matrix_id' => $this->matrixId,
            'system' => $system,
            'action' => $action,
            'payload' => $payload,
        ]);

        if (!isset($this->connectors[$system])) {
            return [
                'status' => 'error',
                'error' => 'ERP connector not registered for system',
                'system' => $system,
            ];
        }

        try {
            $result = call_user_func($this->connectors[$system], $action, $payload);
        } catch (\Throwable $e) {
            $result = [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }

        $record = [
            'execution_id' => uniqid('erp_exec_', true),
            'system' => $system,
            'action' => $action,
            'payload' => $payload,
            'result' => $result,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->integrationHistory[] = $record;
        $this->updatedAt = Carbon::now();

        return $record;
    }

    public function attachToRealityKernel(RealityExecutionKernel $kernel): self
    {
        $kernel->registerSystemHandler(RealityExecutionKernel::SYSTEM_ERP, function (array $command) {
            return $this->routeToERP($command);
        });

        return $this;
    }

    protected function routeToERP(array $command): array
    {
        $action = $command['command'] ?? 'sync';
        $payload = $command['params'] ?? [];
        $system = $command['system'] ?? 'erp';

        return $this->execute($system, $action, $payload);
    }

    public function getIntegrationHistory(): array
    {
        return $this->integrationHistory;
    }

    public function getConnector(string $system): ?callable
    {
        return $this->connectors[$system] ?? null;
    }

    public function toArray(): array
    {
        return [
            'matrix_id' => $this->matrixId,
            'connectors' => array_keys($this->connectors),
            'history_count' => count($this->integrationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【ERP Integration Matrix】\n";
        $text .= "Matrix ID: {$this->matrixId}\n";
        $text .= "Registered Connectors: " . implode(', ', array_keys($this->connectors)) . "\n";
        $text .= "History: " . count($this->integrationHistory) . " records\n";
        $text .= "🌐 Purpose: 现实接入矩阵 - 管理 ERP / 采购 / 库存 / 供应链系统的统一集成通道\n";

        return $text;
    }
}
