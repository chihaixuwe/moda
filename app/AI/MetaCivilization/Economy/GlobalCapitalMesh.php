<?php

namespace App\AI\MetaCivilization\Economy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GlobalCapitalMesh
{
    protected string $meshId;
    protected array $nodes;
    protected array $flows;
    protected array $auditLog;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->meshId = uniqid('global_capital_mesh_', true);
        $this->config = array_merge([
            'default_flow_priority' => 'normal',
            'max_node_exposure' => 0.25,
            'audit_enabled' => true,
        ], $config);
        $this->nodes = [];
        $this->flows = [];
        $this->auditLog = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerNode(string $nodeId, array $metadata = []): array
    {
        $this->nodes[$nodeId] = array_merge(['node_id' => $nodeId, 'registered_at' => Carbon::now()->toDateTimeString()], $metadata);
        $this->updatedAt = Carbon::now();

        return $this->nodes[$nodeId];
    }

    public function allocateCapital(string $source, string $target, float $amount, array $options = []): array
    {
        $flowId = uniqid('capital_flow_', true);
        $flow = [
            'flow_id' => $flowId,
            'source' => $source,
            'target' => $target,
            'amount' => $amount,
            'priority' => $options['priority'] ?? $this->config['default_flow_priority'],
            'purpose' => $options['purpose'] ?? 'allocation',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->flows[$flowId] = $flow;
        $this->auditLog[] = $flow;
        $this->updatedAt = Carbon::now();

        if ($this->config['audit_enabled']) {
            Log::info('[GlobalCapitalMesh] Capital allocated', $flow);
        }

        return $flow;
    }

    public function getNode(string $nodeId): ?array
    {
        return $this->nodes[$nodeId] ?? null;
    }

    public function getFlows(): array
    {
        return array_values($this->flows);
    }

    public function summarizeMesh(): array
    {
        return [
            'mesh_id' => $this->meshId,
            'node_count' => count($this->nodes),
            'flow_count' => count($this->flows),
            'audit_entries' => count($this->auditLog),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'mesh_id' => $this->meshId,
            'config' => $this->config,
            'nodes' => $this->nodes,
            'flows' => $this->getFlows(),
            'audit_log' => $this->auditLog,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $summary = $this->summarizeMesh();
        $text = "【Global Capital Mesh】\n";
        $text .= "Mesh ID: {$this->meshId}\n";
        $text .= "Nodes: {$summary['node_count']}\n";
        $text .= "Flows: {$summary['flow_count']}\n";
        $text .= "Audit Entries: {$summary['audit_entries']}\n";
        $text .= "🌌 Purpose: 统一资本网络 - 编排所有公司、市场、银行与供应链的资本流动\n";

        return $text;
    }
}
