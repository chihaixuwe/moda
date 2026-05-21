<?php

namespace App\AI\Pipeline;

use App\AI\Events\FashionEvent;
use Illuminate\Support\Facades\Log;

class EventPipeline
{
    protected array $stages;

    protected bool $enabled;

    protected array $processedEvents;

    public function __construct()
    {
        $this->stages = [
            'graph_update' => GraphUpdatePipeline::class,
            'vectorization' => VectorizationPipeline::class,
            'trend_analysis' => TrendAnalysisPipeline::class,
            'agent_dispatch' => AgentDispatchPipeline::class,
        ];

        $this->enabled = true;
        $this->processedEvents = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function process(FashionEvent $event): array
    {
        $pipelineId = uniqid('pipeline_', true);

        Log::info('[EventPipeline] Processing event through pipeline', [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
        ]);

        $result = [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
            'started_at' => now()->toDateTimeString(),
            'stages' => [],
            'completed' => false,
            'errors' => [],
        ];

        if (!$this->enabled) {
            $result['completed'] = true;
            $result['message'] = 'Pipeline disabled';
            return $result;
        }

        foreach ($this->stages as $stageName => $stageClass) {
            try {
                $stageResult = $this->processStage($stageName, $stageClass, $event);
                $result['stages'][$stageName] = $stageResult;

                if (!$stageResult['success']) {
                    $result['errors'][] = [
                        'stage' => $stageName,
                        'error' => $stageResult['error'] ?? 'Unknown error',
                    ];
                }
            } catch (\Exception $e) {
                Log::error('[EventPipeline] Stage processing failed', [
                    'pipeline_id' => $pipelineId,
                    'stage' => $stageName,
                    'error' => $e->getMessage(),
                ]);

                $result['errors'][] = [
                    'stage' => $stageName,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $result['completed'] = empty($result['errors']);
        $result['finished_at'] = now()->toDateTimeString();

        $this->processedEvents[] = $result;

        if (count($this->processedEvents) > 100) {
            array_shift($this->processedEvents);
        }

        Log::info('[EventPipeline] Event pipeline processing complete', [
            'pipeline_id' => $pipelineId,
            'completed' => $result['completed'],
            'errors_count' => count($result['errors']),
        ]);

        return $result;
    }

    protected function processStage(string $stageName, string $stageClass, FashionEvent $event): array
    {
        if (!class_exists($stageClass)) {
            return [
                'stage' => $stageName,
                'success' => false,
                'error' => "Stage class {$stageClass} does not exist",
            ];
        }

        $stage = new $stageClass();

        if (method_exists($stage, 'process')) {
            return $stage->process($event);
        }

        return [
            'stage' => $stageName,
            'success' => true,
            'skipped' => true,
            'message' => 'No process method found',
        ];
    }

    public function processBatch(array $events): array
    {
        $results = [];

        foreach ($events as $event) {
            $results[] = $this->process($event);
        }

        return $results;
    }

    public function enable(): self
    {
        $this->enabled = true;
        return $this;
    }

    public function disable(): self
    {
        $this->enabled = false;
        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getProcessedEvents(): array
    {
        return $this->processedEvents;
    }

    public function getRecentEvents(int $limit = 10): array
    {
        return array_slice(array_reverse($this->processedEvents), 0, $limit);
    }

    public function getStats(): array
    {
        $total = count($this->processedEvents);
        $successful = count(array_filter($this->processedEvents, fn($r) => $r['completed']));
        $failed = $total - $successful;

        return [
            'total_events_processed' => $total,
            'successful' => $successful,
            'failed' => $failed,
            'success_rate' => $total > 0 ? round($successful / $total * 100, 2) : 0,
            'enabled' => $this->enabled,
        ];
    }
}
