<?php

namespace App\AI\Evolution;

use Illuminate\Support\Facades\Log;

class MutationEngine
{
    protected array $mutationHistory = [];
    protected int $mutationCount = 0;

    public function mutatePrompt(string $promptTemplate, array $options = []): array
    {
        $mutationType = $options['mutation_type'] ?? $this->selectMutationType();
        $temperature = $options['temperature'] ?? 0.7;

        $mutations = [];

        switch ($mutationType) {
            case 'rewrite':
                $mutations[] = $this->rewritePrompt($promptTemplate, $temperature);
                break;
            case 'expand':
                $mutations[] = $this->expandPrompt($promptTemplate);
                break;
            case 'simplify':
                $mutations[] = $this->simplifyPrompt($promptTemplate);
                break;
            case 'reorder':
                $mutations[] = $this->reorderPrompt($promptTemplate);
                break;
            case 'crossover':
                if (!empty($options['partner_prompt'])) {
                    $mutations[] = $this->crossoverPrompt($promptTemplate, $options['partner_prompt']);
                }
                break;
            default:
                $mutations[] = $this->randomizePrompt($promptTemplate, $temperature);
        }

        $mutationId = uniqid('mutation_', true);
        $this->recordMutation('prompt', $mutationId, $mutationType, $mutations);

        return [
            'mutation_id' => $mutationId,
            'mutation_type' => $mutationType,
            'temperature' => $temperature,
            'variants' => $mutations,
        ];
    }

    public function mutateWorkflow(array $workflowSteps, array $options = []): array
    {
        $mutationType = $options['mutation_type'] ?? $this->selectMutationType();

        $mutatedWorkflow = $workflowSteps;

        switch ($mutationType) {
            case 'add_step':
                $mutatedWorkflow = $this->addWorkflowStep($workflowSteps, $options);
                break;
            case 'remove_step':
                $mutatedWorkflow = $this->removeWorkflowStep($workflowSteps);
                break;
            case 'reorder_steps':
                $mutatedWorkflow = $this->reorderWorkflowSteps($workflowSteps);
                break;
            case 'merge_steps':
                $mutatedWorkflow = $this->mergeWorkflowSteps($workflowSteps);
                break;
            case 'split_step':
                $mutatedWorkflow = $this->splitWorkflowStep($workflowSteps, $options);
                break;
        }

        $mutationId = uniqid('mutation_', true);
        $this->recordMutation('workflow', $mutationId, $mutationType, $mutatedWorkflow);

        return [
            'mutation_id' => $mutationId,
            'mutation_type' => $mutationType,
            'original_steps' => $workflowSteps,
            'mutated_steps' => $mutatedWorkflow,
        ];
    }

    public function mutateModelSelection(array $currentModels, array $options = []): array
    {
        $mutationType = $options['mutation_type'] ?? 'swap';

        $mutatedModels = $currentModels;

        switch ($mutationType) {
            case 'swap':
                $mutatedModels = $this->swapModels($currentModels, $options);
                break;
            case 'add':
                $mutatedModels = $this->addModel($currentModels, $options);
                break;
            case 'remove':
                $mutatedModels = $this->removeModel($currentModels);
                break;
            case 'ensemble':
                $mutatedModels = $this->createEnsemble($currentModels);
                break;
        }

        $mutationId = uniqid('mutation_', true);
        $this->recordMutation('model', $mutationId, $mutationType, $mutatedModels);

        return [
            'mutation_id' => $mutationId,
            'mutation_type' => $mutationType,
            'original_models' => $currentModels,
            'mutated_models' => $mutatedModels,
        ];
    }

    protected function selectMutationType(): string
    {
        $types = ['rewrite', 'expand', 'simplify', 'reorder', 'crossover', 'randomize'];
        return $types[array_rand($types)];
    }

    protected function rewritePrompt(string $prompt, float $temperature): array
    {
        $words = explode(' ', $prompt);
        $mutatedWords = [];

        foreach ($words as $word) {
            if (mt_rand() / mt_getrandmax() < $temperature * 0.2) {
                $mutatedWords[] = $this->getSynonym($word) ?? $word;
            } else {
                $mutatedWords[] = $word;
            }
        }

        return [
            'type' => 'rewrite',
            'original' => $prompt,
            'mutated' => implode(' ', $mutatedWords),
        ];
    }

    protected function expandPrompt(string $prompt): array
    {
        $expansions = [
            ' Please be creative.',
            ' Focus on quality.',
            ' Think step by step.',
            ' Consider the context carefully.',
        ];

        return [
            'type' => 'expand',
            'original' => $prompt,
            'mutated' => $prompt . $expansions[array_rand($expansions)],
        ];
    }

    protected function simplifyPrompt(string $prompt): array
    {
        $sentences = preg_split('/[.!?]+/', $prompt);
        $simplified = array_slice($sentences, 0, max(1, count($sentences) - 1));

        return [
            'type' => 'simplify',
            'original' => $prompt,
            'mutated' => implode('. ', $simplified) . '.',
        ];
    }

    protected function reorderPrompt(string $prompt): array
    {
        $sentences = preg_split('/[.!?]+/', $prompt);
        shuffle($sentences);

        return [
            'type' => 'reorder',
            'original' => $prompt,
            'mutated' => implode('. ', array_filter($sentences)) . '.',
        ];
    }

    protected function crossoverPrompt(string $promptA, string $promptB): array
    {
        $wordsA = explode(' ', $promptA);
        $wordsB = explode(' ', $promptB);

        $crossoverPoint = min(count($wordsA), count($wordsB)) / 2;
        $child = array_merge(array_slice($wordsA, 0, $crossoverPoint), array_slice($wordsB, $crossoverPoint));

        return [
            'type' => 'crossover',
            'parent_a' => $promptA,
            'parent_b' => $promptB,
            'child' => implode(' ', $child),
        ];
    }

    protected function randomizePrompt(string $prompt, float $temperature): array
    {
        return $this->rewritePrompt($prompt, $temperature);
    }

    protected function addWorkflowStep(array $steps, array $options): array
    {
        $newStep = $options['new_step'] ?? ['type' => 'custom', 'name' => 'new_step_' . uniqid()];
        $position = $options['position'] ?? array_rand($steps);

        array_splice($steps, $position, 0, [$newStep]);
        return $steps;
    }

    protected function removeWorkflowStep(array $steps): array
    {
        if (count($steps) <= 1) {
            return $steps;
        }

        $removeIndex = array_rand($steps);
        array_splice($steps, $removeIndex, 1);
        return $steps;
    }

    protected function reorderWorkflowSteps(array $steps): array
    {
        shuffle($steps);
        return $steps;
    }

    protected function mergeWorkflowSteps(array $steps): array
    {
        if (count($steps) < 2) {
            return $steps;
        }

        $mergedStep = [
            'type' => 'merged',
            'name' => 'merged_' . uniqid(),
            'merged_steps' => array_slice($steps, 0, 2),
        ];

        return array_merge([$mergedStep], array_slice($steps, 2));
    }

    protected function splitWorkflowStep(array $steps, array $options): array
    {
        if (empty($steps)) {
            return $steps;
        }

        $splitIndex = array_rand($steps);
        $stepToSplit = $steps[$splitIndex];

        $splitSteps = [
            ['type' => 'split', 'name' => $stepToSplit['name'] . '_part1'],
            ['type' => 'split', 'name' => $stepToSplit['name'] . '_part2'],
        ];

        array_splice($steps, $splitIndex, 1, $splitSteps);
        return $steps;
    }

    protected function swapModels(array $models, array $options): array
    {
        if (count($models) < 2) {
            return $models;
        }

        $swapIndex1 = array_rand($models);
        $swapIndex2 = array_rand($models);

        $temp = $models[$swapIndex1];
        $models[$swapIndex1] = $models[$swapIndex2];
        $models[$swapIndex2] = $temp;

        return $models;
    }

    protected function addModel(array $models, array $options): array
    {
        $newModel = $options['new_model'] ?? ['id' => 'model_' . uniqid(), 'type' => 'llm'];
        $models[] = $newModel;
        return $models;
    }

    protected function removeModel(array $models): array
    {
        if (count($models) <= 1) {
            return $models;
        }

        $removeIndex = array_rand($models);
        array_splice($models, $removeIndex, 1);
        return $models;
    }

    protected function createEnsemble(array $models): array
    {
        return [
            ['type' => 'ensemble', 'models' => $models],
        ];
    }

    protected function getSynonym(string $word): ?string
    {
        $synonyms = [
            'design' => ['create', 'generate', 'produce', 'craft'],
            'good' => ['excellent', 'great', 'superb', 'wonderful'],
            'fast' => ['quick', 'rapid', 'swift', 'speedy'],
            'beautiful' => ['gorgeous', 'stunning', 'lovely', 'elegant'],
            'modern' => ['contemporary', 'current', 'trendy', 'fashionable'],
        ];

        $lowerWord = strtolower($word);
        if (isset($synonyms[$lowerWord])) {
            return $synonyms[$lowerWord][array_rand($synonyms[$lowerWord])];
        }

        return null;
    }

    protected function recordMutation(string $type, string $mutationId, string $mutationType, $result): void
    {
        $this->mutationHistory[] = [
            'type' => $type,
            'mutation_id' => $mutationId,
            'mutation_type' => $mutationType,
            'result' => $result,
            'timestamp' => now()->toDateTimeString(),
        ];

        $this->mutationCount++;

        if (count($this->mutationHistory) > 1000) {
            array_shift($this->mutationHistory);
        }
    }

    public function getStats(): array
    {
        return [
            'mutation_count' => $this->mutationCount,
            'history_count' => count($this->mutationHistory),
            'recent_mutations' => array_slice($this->mutationHistory, -10),
        ];
    }

    public function getMutationHistory(int $limit = 100): array
    {
        return array_slice($this->mutationHistory, -$limit);
    }
}
