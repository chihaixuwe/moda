<?php

namespace App\AI\Pipeline;

use App\AI\Events\FashionEvent;
use Illuminate\Support\Facades\Log;

class AgentDispatchPipeline
{
    public function process(FashionEvent $event): array
    {
        $pipelineId = uniqid('agent_dispatch_', true);

        Log::info('[AgentDispatchPipeline] Dispatching agents for event', [
            'pipeline_id' => $pipelineId,
            'event_id' => $event->eventId,
            'event_type' => $event->eventType,
        ]);

        $result = [
            'pipeline_id' => $pipelineId,
            'success' => true,
            'agents_dispatched' => [],
            'tasks_created' => [],
            'notifications_sent' => [],
        ];

        try {
            $dispatchResult = $this->dispatch($event);
            $result = array_merge($result, $dispatchResult);
        } catch (\Exception $e) {
            Log::error('[AgentDispatchPipeline] Agent dispatch failed', [
                'pipeline_id' => $pipelineId,
                'error' => $e->getMessage(),
            ]);

            $result['success'] = false;
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    protected function dispatch(FashionEvent $event): array
    {
        $agentsDispatched = [];
        $tasksCreated = [];
        $notificationsSent = [];

        $eventType = $event->eventType;
        $userId = $event->userId;
        $payload = $event->payload;
        $weight = $event->getWeight();

        if ($weight >= 5) {
            $agentsDispatched[] = [
                'agent' => 'StylistAgent',
                'reason' => 'high_weight_event',
                'event_type' => $eventType,
                'user_id' => $userId,
            ];

            $tasksCreated[] = [
                'task' => 'analyze_user_preference',
                'user_id' => $userId,
                'priority' => $weight >= 10 ? 'high' : 'medium',
            ];
        }

        switch ($eventType) {
            case FashionEvent::EVENT_TYPE_PURCHASE:
                $agentsDispatched[] = [
                    'agent' => 'BuyerAgent',
                    'reason' => 'purchase_event',
                    'user_id' => $userId,
                ];

                $tasksCreated[] = [
                    'task' => 'analyze_purchase_pattern',
                    'user_id' => $userId,
                    'priority' => 'high',
                ];

                $agentsDispatched[] = [
                    'agent' => 'TrendAgent',
                    'reason' => 'sales_data',
                    'user_id' => $userId,
                ];
                break;

            case FashionEvent::EVENT_TYPE_TRY_ON:
                $agentsDispatched[] = [
                    'agent' => 'StylistAgent',
                    'reason' => 'try_on_event',
                    'user_id' => $userId,
                ];

                $tasksCreated[] = [
                    'task' => 'refine_size_recommendation',
                    'user_id' => $userId,
                    'priority' => 'medium',
                ];
                break;

            case FashionEvent::EVENT_TYPE_SEARCH:
                $agentsDispatched[] = [
                    'agent' => 'StylistAgent',
                    'reason' => 'search_intent',
                    'user_id' => $userId,
                ];

                if (isset($payload['query'])) {
                    $tasksCreated[] = [
                        'task' => 'enhance_search_recommendations',
                        'query' => $payload['query'],
                        'user_id' => $userId,
                        'priority' => 'medium',
                    ];
                }
                break;

            case FashionEvent::EVENT_TYPE_CONVERSATION:
                $agentsDispatched[] = [
                    'agent' => 'StylistAgent',
                    'reason' => 'conversation_context',
                    'user_id' => $userId,
                ];

                $agentsDispatched[] = [
                    'agent' => 'DesignerAgent',
                    'reason' => 'design_inquiry',
                    'user_id' => $userId,
                ];
                break;

            case FashionEvent::EVENT_TYPE_TREND_CAPTURE:
                $agentsDispatched[] = [
                    'agent' => 'TrendAgent',
                    'reason' => 'new_trend_captured',
                ];

                $agentsDispatched[] = [
                    'agent' => 'BuyerAgent',
                    'reason' => 'trend_impact_analysis',
                ];

                $agentsDispatched[] = [
                    'agent' => 'DesignerAgent',
                    'reason' => 'trend_inspiration',
                ];

                $tasksCreated[] = [
                    'task' => 'assess_trend_opportunity',
                    'priority' => 'high',
                ];

                $notificationsSent[] = [
                    'type' => 'trend_alert',
                    'recipient' => 'buying_team',
                ];
                break;
        }

        Log::info('[AgentDispatchPipeline] Agent dispatch complete', [
            'agents_dispatched_count' => count($agentsDispatched),
            'tasks_created_count' => count($tasksCreated),
            'notifications_sent_count' => count($notificationsSent),
        ]);

        return [
            'agents_dispatched' => $agentsDispatched,
            'tasks_created' => $tasksCreated,
            'notifications_sent' => $notificationsSent,
        ];
    }
}
