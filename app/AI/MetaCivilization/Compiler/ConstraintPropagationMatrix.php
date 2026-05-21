<?php

namespace App\AI\MetaCivilization\Compiler;

use Illuminate\Support\Facades\Log;

class ConstraintPropagationMatrix
{
    protected string $matrixId;
    protected array $constraints;
    protected array $propagationResults;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->matrixId = uniqid('constraint_matrix_', true);
        $this->constraints = [];
        $this->propagationResults = [];
        $this->config = array_merge([
            'max_depth' => 5,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function addConstraint(string $id, array $definition): void
    {
        $this->constraints[$id] = array_merge(['constraint_id' => $id], $definition);
        Log::info('[ConstraintPropagationMatrix] Constraint added', ['constraint_id' => $id]);
    }

    public function propagate(): array
    {
        foreach ($this->constraints as $id => $constraint) {
            $this->propagationResults[$id] = array_merge($constraint, [
                'propagated_at' => now()->toDateTimeString(),
                'status' => 'resolved',
            ]);
        }

        Log::info('[ConstraintPropagationMatrix] Constraints propagated', ['count' => count($this->propagationResults)]);

        return array_values($this->propagationResults);
    }
}
