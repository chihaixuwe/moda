<?php

namespace App\AI\Observability;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class WorkflowExecutionGraph
{
    public function __construct()
    {
        Log::info('[WorkflowExecutionGraph] Initialized');
    }

    public function buildGraphFromTrace(array $trace): array
    {
        $timeline = $trace['timeline'] ?? [];
        $nodes = [];
        $edges = [];
        $previousNode = null;

        foreach ($timeline as $index => $item) {
            $nodeId = $item['node_id'] ?? ($item['node_name'] ?? 'node_' . $index);
            $nodeName = $item['node_name'] ?? 'step_' . $index;
            $duration = Arr::get($item, 'duration_ms', 0.0);
            $summary = $this->buildNodeSummary($item);

            $nodes[] = [
                'id' => $nodeId,
                'label' => $nodeName,
                'type' => $item['type'] ?? 'step',
                'status' => $item['success'] === false ? 'failed' : 'completed',
                'duration_ms' => $duration,
                'started_at' => $item['timestamp'] ?? null,
                'result_status' => isset($item['result']) ? 'available' : 'pending',
                'summary' => $summary,
                'payload' => $item,
            ];

            if ($previousNode !== null) {
                $edges[] = [
                    'from' => $previousNode,
                    'to' => $nodeId,
                    'label' => 'next',
                ];
            }

            if (!empty($item['parent_node_id'])) {
                $edges[] = [
                    'from' => $item['parent_node_id'],
                    'to' => $nodeId,
                    'label' => 'parent',
                ];
            }

            $previousNode = $nodeId;
        }

        return [
            'trace_id' => $trace['trace_id'] ?? null,
            'workflow_id' => $trace['workflow_id'] ?? null,
            'workflow_name' => $trace['workflow_name'] ?? null,
            'status' => $trace['status'] ?? null,
            'started_at' => $trace['started_at'] ?? null,
            'completed_at' => $trace['completed_at'] ?? null,
            'duration_seconds' => $trace['duration_seconds'] ?? 0,
            'nodes' => $nodes,
            'edges' => $this->deduplicateEdges($edges),
        ];
    }

    protected function buildNodeSummary(array $node): string
    {
        $parts = [];

        if (!empty($node['node_name'])) {
            $parts[] = $node['node_name'];
        }

        if (!empty($node['type'])) {
            $parts[] = sprintf('type=%s', $node['type']);
        }

        if (isset($node['duration_ms'])) {
            $parts[] = sprintf('duration=%.2fms', $node['duration_ms']);
        }

        if (isset($node['success'])) {
            $parts[] = $node['success'] ? 'success' : 'failure';
        }

        if (!empty($node['error'])) {
            $parts[] = sprintf('error=%s', substr($node['error'], 0, 120));
        }

        return implode(' | ', $parts);
    }

    protected function deduplicateEdges(array $edges): array
    {
        $seen = [];
        $result = [];

        foreach ($edges as $edge) {
            $key = implode('|', [$edge['from'] ?? '', $edge['to'] ?? '', $edge['label'] ?? '']);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $edge;
            }
        }

        return $result;
    }

    public static function make(): self
    {
        return new self();
    }
}
