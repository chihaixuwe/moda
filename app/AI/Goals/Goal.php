<?php

namespace App\AI\Goals;

class Goal
{
    protected string $goalId;
    protected string $name;
    protected string $description;
    protected float $targetValue;
    protected array $constraints;
    protected string $status;

    public function __construct(
        string $name,
        string $description = '',
        float $targetValue = 1.0,
        array $constraints = []
    ) {
        $this->goalId = uniqid('goal_', true);
        $this->name = $name;
        $this->description = $description;
        $this->targetValue = $targetValue;
        $this->constraints = $constraints;
        $this->status = 'pending';
    }

    public function getId(): string
    {
        return $this->goalId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getTargetValue(): float
    {
        return $this->targetValue;
    }

    public function getConstraints(): array
    {
        return $this->constraints;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'goal_id' => $this->goalId,
            'name' => $this->name,
            'description' => $this->description,
            'target_value' => $this->targetValue,
            'constraints' => $this->constraints,
            'status' => $this->status,
        ];
    }

    public static function make(string $name, string $description = '', float $targetValue = 1.0, array $constraints = []): self
    {
        return new self($name, $description, $targetValue, $constraints);
    }
}
