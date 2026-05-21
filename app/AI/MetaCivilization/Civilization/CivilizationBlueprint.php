<?php

namespace App\AI\MetaCivilization\Civilization;

use Illuminate\Support\Facades\Log;

class CivilizationBlueprint
{
    protected string $blueprintId;
    protected array $structure;
    protected array $config;

    public function __construct(array $structure = [], array $config = [])
    {
        $this->blueprintId = uniqid('civilization_blueprint_', true);
        $this->structure = $structure;
        $this->config = array_merge([
            'stability_weight' => 0.5,
            'innovation_weight' => 0.5,
        ], $config);
    }

    public static function make(array $structure = [], array $config = []): self
    {
        return new self($structure, $config);
    }

    public function toArray(): array
    {
        return [
            'blueprint_id' => $this->blueprintId,
            'structure' => $this->structure,
            'config' => $this->config,
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Blueprint】\n";
        $text .= "Blueprint ID: {$this->blueprintId}\n";
        $text .= "Structure: " . json_encode($this->structure) . "\n";
        $text .= "🌌 Purpose: 设计新文明结构与制度\n";

        return $text;
    }
}
