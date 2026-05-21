<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;

class DataMinerAgent extends BaseAgent
{
    protected string $name = 'data-miner-agent';
    protected string $description = '负责抓取原始数据、清洗与初步解析的 Agent';
    protected array $capabilities = [
        'crawl_site',
        'extract_entities',
        'image_preprocess',
    ];

    protected function doExecuteTask(AgentTask $task): array
    {
        $type = $task->getTaskType();
        switch ($type) {
            case 'crawl_site':
                return $this->crawlSite($task);
            case 'extract_entities':
                return $this->extractEntities($task);
            default:
                throw new \Exception("Unknown task: {$type}");
        }
    }

    protected function crawlSite(AgentTask $task): array
    {
        $source = $task->get('source');
        // stub: return sample crawl result
        return [
            'source' => $source,
            'items_crawled' => 3,
            'samples' => [
                ['title' => 'Crawl Sample A', 'image' => 'https://images.unsplash.com/photo-1'],
            ],
        ];
    }

    protected function extractEntities(AgentTask $task): array
    {
        $payload = $task->get('payload', []);
        // stub: pretend we extracted color/style
        return [
            'extracted' => [
                'colors' => ['black', 'ivory'],
                'styles' => ['minimalism'],
            ],
        ];
    }
}
