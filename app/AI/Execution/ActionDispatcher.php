<?php

namespace App\AI\Execution;

use App\AI\Connectors\ShopifyConnector;
use App\AI\Connectors\StripeConnector;
use App\AI\Connectors\ERPConnector;
use App\AI\Connectors\WarehouseConnector;
use App\AI\Connectors\TikTokConnector;
use App\AI\Connectors\InstagramConnector;
use App\AI\Connectors\WhatsAppConnector;
use Illuminate\Support\Facades\Log;

class ActionDispatcher
{
    protected ?ShopifyConnector $shopifyConnector;
    protected ?StripeConnector $stripeConnector;
    protected ?ERPConnector $erpConnector;
    protected ?WarehouseConnector $warehouseConnector;
    protected ?TikTokConnector $tiktokConnector;
    protected ?InstagramConnector $instagramConnector;
    protected ?WhatsAppConnector $whatsappConnector;

    protected array $dispatchedActions = [];

    public function __construct(
        ?ShopifyConnector $shopifyConnector = null,
        ?StripeConnector $stripeConnector = null,
        ?ERPConnector $erpConnector = null,
        ?WarehouseConnector $warehouseConnector = null,
        ?TikTokConnector $tiktokConnector = null,
        ?InstagramConnector $instagramConnector = null,
        ?WhatsAppConnector $whatsappConnector = null
    ) {
        $this->shopifyConnector = $shopifyConnector;
        $this->stripeConnector = $stripeConnector;
        $this->erpConnector = $erpConnector;
        $this->warehouseConnector = $warehouseConnector;
        $this->tiktokConnector = $tiktokConnector;
        $this->instagramConnector = $instagramConnector;
        $this->whatsappConnector = $whatsappConnector;
    }

    public function dispatchActions(array $tasks): array
    {
        $actions = [];

        foreach ($tasks as $task) {
            $taskActions = $this->dispatchTaskActions($task);
            $actions = array_merge($actions, $taskActions);
        }

        return $actions;
    }

    protected function dispatchTaskActions(array $task): array
    {
        $taskId = $task['task_id'] ?? uniqid();
        $type = $task['type'] ?? 'unknown';
        $result = $task['result'] ?? null;

        $actions = [];

        switch ($type) {
            case 'list':
                $actions = $this->dispatchListActions($task, $result);
                break;
            case 'adjust_price':
                $actions = $this->dispatchPriceActions($task, $result);
                break;
            case 'recommend':
                $actions = $this->dispatchRecommendActions($task, $result);
                break;
            case 'advertise':
                $actions = $this->dispatchAdvertiseActions($task, $result);
                break;
            case 'crawl':
                $actions = $this->dispatchCrawlActions($task, $result);
                break;
            case 'generate':
                $actions = $this->dispatchGenerateActions($task, $result);
                break;
            default:
                $actions[] = $this->createAction($taskId, $type, 'simulated', ['status' => 'simulated']);
        }

        foreach ($actions as $action) {
            $this->dispatchedActions[] = $action;
        }

        return $actions;
    }

    protected function dispatchListActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];

        if ($this->shopifyConnector) {
            $actions[] = $this->createAction($taskId, 'shopify', 'create_product', [
                'connector' => 'Shopify',
                'status' => 'dispatched',
            ]);
        }

        if ($this->erpConnector) {
            $actions[] = $this->createAction($taskId, 'erp', 'sync_product', [
                'connector' => 'ERP',
                'status' => 'dispatched',
            ]);
        }

        if ($this->warehouseConnector) {
            $actions[] = $this->createAction($taskId, 'warehouse', 'update_inventory', [
                'connector' => 'Warehouse',
                'status' => 'dispatched',
            ]);
        }

        if (empty($actions)) {
            $actions[] = $this->createAction($taskId, 'list', 'create_listing_simulated', [
                'status' => 'simulated',
                'products_listed' => 10,
            ]);
        }

        return $actions;
    }

    protected function dispatchPriceActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];
        $decisionData = $task['decision_data'] ?? [];
        $adjustment = $decisionData['adjustment_percent'] ?? 0;

        if ($this->shopifyConnector) {
            $actions[] = $this->createAction($taskId, 'shopify', 'update_prices', [
                'connector' => 'Shopify',
                'adjustment_percent' => $adjustment,
                'status' => 'dispatched',
            ]);
        }

        if ($this->erpConnector) {
            $actions[] = $this->createAction($taskId, 'erp', 'sync_prices', [
                'connector' => 'ERP',
                'adjustment_percent' => $adjustment,
                'status' => 'dispatched',
            ]);
        }

        if (empty($actions)) {
            $actions[] = $this->createAction($taskId, 'price', 'update_prices_simulated', [
                'status' => 'simulated',
                'adjustment_percent' => $adjustment,
                'products_updated' => 25,
            ]);
        }

        return $actions;
    }

    protected function dispatchRecommendActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];
        $decisionData = $task['decision_data'] ?? [];
        $trendingStyles = $decisionData['trending_styles'] ?? [];

        if ($this->tiktokConnector) {
            $actions[] = $this->createAction($taskId, 'tiktok', 'update_recommendations', [
                'connector' => 'TikTok',
                'trending_styles' => $trendingStyles,
                'status' => 'dispatched',
            ]);
        }

        if ($this->instagramConnector) {
            $actions[] = $this->createAction($taskId, 'instagram', 'update_recommendations', [
                'connector' => 'Instagram',
                'trending_styles' => $trendingStyles,
                'status' => 'dispatched',
            ]);
        }

        if (empty($actions)) {
            $actions[] = $this->createAction($taskId, 'recommend', 'update_recommendations_simulated', [
                'status' => 'simulated',
                'recommendations_updated' => 500,
                'trending_styles' => $trendingStyles,
            ]);
        }

        return $actions;
    }

    protected function dispatchAdvertiseActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];
        $decisionData = $task['decision_data'] ?? [];
        $budgetMultiplier = $decisionData['budget_multiplier'] ?? 1;

        if ($this->tiktokConnector) {
            $actions[] = $this->createAction($taskId, 'tiktok', 'launch_campaign', [
                'connector' => 'TikTok',
                'budget_multiplier' => $budgetMultiplier,
                'status' => 'dispatched',
            ]);
        }

        if ($this->instagramConnector) {
            $actions[] = $this->createAction($taskId, 'instagram', 'launch_campaign', [
                'connector' => 'Instagram',
                'budget_multiplier' => $budgetMultiplier,
                'status' => 'dispatched',
            ]);
        }

        if (empty($actions)) {
            $actions[] = $this->createAction($taskId, 'advertise', 'launch_campaign_simulated', [
                'status' => 'simulated',
                'budget_multiplier' => $budgetMultiplier,
                'campaigns_launched' => 2,
            ]);
        }

        return $actions;
    }

    protected function dispatchCrawlActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];
        $decisionData = $task['decision_data'] ?? [];
        $targetSources = $decisionData['target_sources'] ?? [];

        $actions[] = $this->createAction($taskId, 'crawl', 'crawl_sources', [
            'status' => 'simulated',
            'sources_crawled' => count($targetSources),
            'target_sources' => $targetSources,
            'items_crawled' => 50,
        ]);

        return $actions;
    }

    protected function dispatchGenerateActions(array $task, $result): array
    {
        $actions = [];
        $taskId = $task['task_id'];
        $decisionData = $task['decision_data'] ?? [];
        $targetCount = $decisionData['target_count'] ?? 1;

        $actions[] = $this->createAction($taskId, 'generate', 'generate_designs', [
            'status' => 'simulated',
            'designs_generated' => $targetCount,
        ]);

        return $actions;
    }

    protected function createAction(string $taskId, string $type, string $action, array $data): array
    {
        $actionId = uniqid('action_', true);

        $actionData = [
            'action_id' => $actionId,
            'task_id' => $taskId,
            'type' => $type,
            'action' => $action,
            'data' => $data,
            'status' => 'dispatched',
            'dispatched_at' => now()->toDateTimeString(),
        ];

        Log::info('[ActionDispatcher] Action dispatched', $actionData);

        return $actionData;
    }

    public function getDispatchedActions(int $limit = 50): array
    {
        return array_slice($this->dispatchedActions, -$limit);
    }

    public function getDashboardData(): array
    {
        return [
            'dispatched_count' => count($this->dispatchedActions),
            'recent_actions' => array_slice($this->dispatchedActions, -10),
            'connectors' => [
                'shopify' => $this->shopifyConnector ? 'connected' : 'not_configured',
                'stripe' => $this->stripeConnector ? 'connected' : 'not_configured',
                'erp' => $this->erpConnector ? 'connected' : 'not_configured',
                'warehouse' => $this->warehouseConnector ? 'connected' : 'not_configured',
                'tiktok' => $this->tiktokConnector ? 'connected' : 'not_configured',
                'instagram' => $this->instagramConnector ? 'connected' : 'not_configured',
                'whatsapp' => $this->whatsappConnector ? 'connected' : 'not_configured',
            ],
        ];
    }
}
