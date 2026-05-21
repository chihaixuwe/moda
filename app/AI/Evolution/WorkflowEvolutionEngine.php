<?php

namespace App\AI\Evolution;

use App\AI\Metrics\WorkflowMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WorkflowEvolutionEngine
{
    protected MutationEngine $mutationEngine;
    protected FitnessEvaluator $fitnessEvaluator;
    protected WorkflowMetrics $workflowMetrics;

    protected array $workflowPopulation = [];
    protected array $bestWorkflows = [];
    protected array $evolutionHistory = [];

    public function __construct(MutationEngine $mutationEngine, FitnessEvaluator $fitnessEvaluator, WorkflowMetrics $workflowMetrics)
    {
        $this->mutationEngine = $mutationEngine;
        $this->fitnessEvaluator = $fitnessEvaluator;
        $this->workflowMetrics = $workflowMetrics;
    }

    public function evolve(array $fitnessScores): array
    {
        $workflowScores = $fitnessScores['workflows'] ?? [];

        if ($workflowScores) {
            $this->updateBestWorkflows($workflowScores);
        }

        $mutations = $this->generateWorkflowMutations($workflowScores);
        $this->recordEvolution($mutations);

        return [
            'best_workflows' => $this->bestWorkflows,
            'mutations' => $mutations,
            'population_size' => count($this->workflowPopulation),
        ];
    }

    protected function updateBestWorkflows(array $workflowScores): void
    {
        $workflowScores = array_filter($workflowScores, fn($ws) => $ws['should_keep'] ?? false);

        usort($workflowScores, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        $this->bestWorkflows = array_slice($workflowScores, 0, 5);

        foreach ($this->bestWorkflows as $workflow) {
            $this->workflowPopulation[$workflow['workflow_id']] = $workflow;
        }

        Cache::put('evolution:best_workflows', $this->bestWorkflows, 86400);
    }

    protected function generateWorkflowMutations(array $workflowScores): array
    {
        $mutations = [];

        $candidates = array_filter($workflowScores, fn($ws) => $ws['should_mutate'] ?? false);

        foreach ($candidates as $candidate) {
            $workflowSteps = $candidate['metrics']['steps'] ?? ['crawl', 'analyze', 'generate'];

            $mutation = $this->mutationEngine->mutateWorkflow($workflowSteps);

            $mutations[] = [
                'parent_workflow_id' => $candidate['workflow_id'],
                'parent_fitness' => $candidate['fitness_score'],
                'mutation' => $mutation,
            ];
        }

        if (empty($mutations) && !empty($this->bestWorkflows)) {
            $bestWorkflow = $this->bestWorkflows[0];
            $bestSteps = $bestWorkflow['metrics']['steps'] ?? ['crawl', 'analyze', 'generate'];

            $mutation = $this->mutationEngine->mutateWorkflow($bestSteps, [
                'mutation_type' => 'reorder_steps',
            ]);

            $mutations[] = [
                'parent_workflow_id' => $bestWorkflow['workflow_id'],
                'parent_fitness' => $bestWorkflow['fitness_score'],
                'mutation' => $mutation,
            ];
        }

        return $mutations;
    }

    public function deploy(array $mutations): array
    {
        $deployments = [];

        foreach ($mutations as $mutation) {
            $mutationId = $mutation['mutation']['mutation_id'] ?? uniqid();
            $mutatedSteps = $mutation['mutation']['mutated_steps'] ?? [];

            if (!empty($mutatedSteps)) {
                $workflowId = 'workflow_variant_' . uniqid();

                $deployments[] = [
                    'workflow_id' => $workflowId,
                    'mutation_id' => $mutationId,
                    'steps' => $mutatedSteps,
                    'mutation_type' => $mutation['mutation']['mutation_type'],
                    'status' => 'deployed',
                    'deployed_at' => now()->toDateTimeString(),
                ];

                $this->workflowPopulation[$workflowId] = [
                    'workflow_id' => $workflowId,
                    'steps' => $mutatedSteps,
                    'source' => 'mutation',
                    'created_at' => now()->toDateTimeString(),
                ];
            }
        }

        Log::info('[WorkflowEvolutionEngine] Workflows deployed', ['count' => count($deployments)]);

        return $deployments;
    }

    public function getBestWorkflow(): ?array
    {
        return $this->bestWorkflows[0] ?? Cache::get('evolution:best_workflows')[0] ?? null;
    }

    public function getTopWorkflows(int $limit = 3): array
    {
        return array_slice($this->bestWorkflows, 0, $limit);
    }

    public function registerWorkflow(string $workflowId, array $steps, array $metadata = []): void
    {
        $this->workflowPopulation[$workflowId] = [
            'workflow_id' => $workflowId,
            'steps' => $steps,
            'metadata' => $metadata,
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function recordEvolution(array $mutations): void
    {
        $this->evolutionHistory[] = [
            'timestamp' => now()->toDateTimeString(),
            'mutations' => $mutations,
            'best_workflows_count' => count($this->bestWorkflows),
            'population_size' => count($this->workflowPopulation),
        ];

        if (count($this->evolutionHistory) > 100) {
            array_shift($this->evolutionHistory);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'best_workflows' => $this->bestWorkflows,
            'population_size' => count($this->workflowPopulation),
            'evolution_cycles' => count($this->evolutionHistory),
            'top_performer' => $this->getBestWorkflow(),
        ];
    }

    public function getEvolutionHistory(int $limit = 10): array
    {
        return array_slice($this->evolutionHistory, -$limit);
    }

    public function reset(): void
    {
        $this->workflowPopulation = [];
        $this->bestWorkflows = [];
        $this->evolutionHistory = [];
        Log::info('[WorkflowEvolutionEngine] Reset');
    }
}
