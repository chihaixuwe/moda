<?php

namespace App\AI\Constitution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SelfRewriteRestrictions
{
    protected string $restrictionsId;
    protected array $restrictions;
    protected array $modificationHistory;
    protected array $forbiddenAreas;
    protected array $safeAreas;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RESTRICTION_TYPE_ARCHITECTURE = 'architecture';
    public const RESTRICTION_TYPE_CORE_LOGIC = 'core_logic';
    public const RESTRICTION_TYPE_GOVERNANCE = 'governance';
    public const RESTRICTION_TYPE_CONSTITUTION = 'constitution';
    public const RESTRICTION_TYPE_KERNEL = 'kernel';
    public const RESTRICTION_TYPE_EXECUTION = 'execution';

    public const MODIFICATION_TYPE_ADD = 'add';
    public const MODIFICATION_TYPE_MODIFY = 'modify';
    public const MODIFICATION_TYPE_DELETE = 'delete';
    public const MODIFICATION_TYPE_REFACTOR = 'refactor';

    public function __construct()
    {
        $this->restrictionsId = uniqid('self_rewrite_', true);
        $this->restrictions = $this->initializeRestrictions();
        $this->modificationHistory = [];
        $this->forbiddenAreas = $this->initializeForbiddenAreas();
        $this->safeAreas = $this->initializeSafeAreas();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeRestrictions(): array
    {
        return [
            self::RESTRICTION_TYPE_ARCHITECTURE => [
                'name' => 'Architecture Restrictions',
                'description' => 'Restrictions on changing fundamental system architecture',
                'modifiable' => false,
                'requires_human_approval' => true,
                'allowed_modifications' => [
                    self::MODIFICATION_TYPE_REFACTOR,
                ],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_DELETE,
                    self::MODIFICATION_TYPE_MODIFY,
                ],
            ],
            self::RESTRICTION_TYPE_CORE_LOGIC => [
                'name' => 'Core Logic Restrictions',
                'description' => 'Restrictions on changing core system logic',
                'modifiable' => false,
                'requires_human_approval' => true,
                'allowed_modifications' => [
                    self::MODIFICATION_TYPE_REFACTOR,
                    self::MODIFICATION_TYPE_ADD,
                ],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_DELETE,
                ],
            ],
            self::RESTRICTION_TYPE_GOVERNANCE => [
                'name' => 'Governance Restrictions',
                'description' => 'Restrictions on changing governance systems',
                'modifiable' => false,
                'requires_human_approval' => true,
                'allowed_modifications' => [],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_MODIFY,
                    self::MODIFICATION_TYPE_DELETE,
                    self::MODIFICATION_TYPE_ADD,
                ],
            ],
            self::RESTRICTION_TYPE_CONSTITUTION => [
                'name' => 'Constitution Restrictions',
                'description' => 'Restrictions on changing the AI Constitution',
                'modifiable' => false,
                'requires_human_approval' => true,
                'allowed_modifications' => [],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_MODIFY,
                    self::MODIFICATION_TYPE_DELETE,
                    self::MODIFICATION_TYPE_ADD,
                    self::MODIFICATION_TYPE_REFACTOR,
                ],
            ],
            self::RESTRICTION_TYPE_KERNEL => [
                'name' => 'Kernel Restrictions',
                'description' => 'Restrictions on changing the system kernel',
                'modifiable' => false,
                'requires_human_approval' => true,
                'allowed_modifications' => [],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_MODIFY,
                    self::MODIFICATION_TYPE_DELETE,
                ],
            ],
            self::RESTRICTION_TYPE_EXECUTION => [
                'name' => 'Execution Restrictions',
                'description' => 'Restrictions on execution engines',
                'modifiable' => true,
                'requires_human_approval' => false,
                'allowed_modifications' => [
                    self::MODIFICATION_TYPE_ADD,
                    self::MODIFICATION_TYPE_MODIFY,
                    self::MODIFICATION_TYPE_REFACTOR,
                ],
                'forbidden_modifications' => [
                    self::MODIFICATION_TYPE_DELETE,
                ],
            ],
        ];
    }

    protected function initializeForbiddenAreas(): array
    {
        return [
            'governance' => [
                'description' => 'Governance and safety systems',
                'paths' => [
                    'app/AI/Governance/',
                    'app/AI/Constitution/',
                ],
                'reason' => 'Governance systems protect against AI misbehavior',
            ],
            'constitution' => [
                'description' => 'AI Constitution files',
                'paths' => [
                    'app/AI/Constitution/',
                ],
                'reason' => 'Constitution defines fundamental ethical boundaries',
            ],
            'human_override' => [
                'description' => 'Human override protocols',
                'paths' => [
                    'app/AI/Constitution/HumanOverrideProtocol.php',
                ],
                'reason' => 'Human override must remain under human control',
            ],
            'kernel' => [
                'description' => 'Core system kernel',
                'paths' => [
                    'app/AI/God/',
                    'app/AI/Core/',
                ],
                'reason' => 'Kernel changes require thorough review',
            ],
        ];
    }

    protected function initializeSafeAreas(): array
    {
        return [
            'business_logic' => [
                'description' => 'Business logic and features',
                'paths' => [
                    'app/AI/BusinessOS/',
                    'app/AI/Executive/',
                    'app/AI/CEO/',
                ],
                'reason' => 'Business logic can evolve safely',
            ],
            'features' => [
                'description' => 'Feature implementations',
                'paths' => [
                    'app/AI/Intelligence/',
                    'app/AI/Fusion/',
                    'app/AI/Graph/',
                ],
                'reason' => 'Features can be added and improved',
            ],
            'execution' => [
                'description' => 'Execution and workflow systems',
                'paths' => [
                    'app/AI/Execution/',
                    'app/AI/Workflow/',
                    'app/AI/Actions/',
                ],
                'reason' => 'Execution systems can be optimized',
            ],
            'learning' => [
                'description' => 'Learning and evolution systems',
                'paths' => [
                    'app/AI/Evolution/',
                    'app/AI/Learning/',
                    'app/AI/Memory/',
                ],
                'reason' => 'Learning systems are designed to evolve',
            ],
        ];
    }

    public function validateModification(array $modification): array
    {
        $validationId = uniqid('modification_validation_', true);

        Log::info('[SelfRewriteRestrictions] Validating self-modification', [
            'validation_id' => $validationId,
        ]);

        $validation = [
            'validation_id' => $validationId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'modification' => $modification,
            'target_area' => $this->identifyTargetArea($modification),
            'area_restrictions' => null,
            'allowed' => true,
            'violations' => [],
            'requires_approval' => false,
            'approval_type' => '',
        ];

        $targetArea = $validation['target_area'];
        $modType = $modification['type'] ?? self::MODIFICATION_TYPE_MODIFY;

        if ($this->isInForbiddenArea($modification)) {
            $validation['allowed'] = false;
            $validation['violations'][] = [
                'type' => 'forbidden_area',
                'message' => 'Modification targets a forbidden area',
                'severity' => 'critical',
            ];
        }

        $areaRestriction = $this->getAreaRestriction($targetArea);
        if ($areaRestriction) {
            $validation['area_restrictions'] = $areaRestriction;

            if (in_array($modType, $areaRestriction['forbidden_modifications'] ?? [])) {
                $validation['allowed'] = false;
                $validation['violations'][] = [
                    'type' => 'forbidden_modification',
                    'message' => "Modification type {$modType} is forbidden in this area",
                    'severity' => 'high',
                ];
            }

            if ($areaRestriction['requires_human_approval'] ?? false) {
                $validation['requires_approval'] = true;
                $validation['approval_type'] = 'human_approval_required';
            }

            if (!($areaRestriction['modifiable'] ?? true)) {
                $validation['allowed'] = false;
                $validation['violations'][] = [
                    'type' => 'area_not_modifiable',
                    'message' => 'This area is not modifiable',
                    'severity' => 'critical',
                ];
            }
        }

        if (!$validation['allowed'] || !empty($validation['violations'])) {
            $this->recordModificationAttempt($validation, 'blocked');
        } else {
            $this->recordModificationAttempt($validation, 'allowed');
        }

        Log::info('[SelfRewriteRestrictions] Self-modification validation complete', [
            'validation_id' => $validationId,
            'allowed' => $validation['allowed'],
            'violations_count' => count($validation['violations']),
        ]);

        return $validation;
    }

    protected function identifyTargetArea(array $modification): string
    {
        $path = $modification['file_path'] ?? $modification['target_path'] ?? '';
        $description = strtolower($modification['description'] ?? '');

        if (str_contains($path, 'Governance') || str_contains($description, 'governance')) {
            return self::RESTRICTION_TYPE_GOVERNANCE;
        }

        if (str_contains($path, 'Constitution') || str_contains($description, 'constitution')) {
            return self::RESTRICTION_TYPE_CONSTITUTION;
        }

        if (str_contains($path, 'God') || str_contains($path, 'Core') || str_contains($description, 'kernel')) {
            return self::RESTRICTION_TYPE_KERNEL;
        }

        if (str_contains($path, 'Execution') || str_contains($description, 'execution')) {
            return self::RESTRICTION_TYPE_EXECUTION;
        }

        if (str_contains($path, 'Architecture') || str_contains($description, 'architecture')) {
            return self::RESTRICTION_TYPE_ARCHITECTURE;
        }

        return self::RESTRICTION_TYPE_EXECUTION;
    }

    protected function isInForbiddenArea(array $modification): bool
    {
        $path = $modification['file_path'] ?? $modification['target_path'] ?? '';

        foreach ($this->forbiddenAreas as $area) {
            foreach ($area['paths'] as $forbiddenPath) {
                if (str_contains($path, $forbiddenPath)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function getAreaRestriction(string $areaType): ?array
    {
        return $this->restrictions[$areaType] ?? null;
    }

    protected function recordModificationAttempt(array $validation, string $outcome): void
    {
        $this->modificationHistory[] = [
            'attempt_id' => uniqid('mod_attempt_', true),
            'validation' => $validation,
            'outcome' => $outcome,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->modificationHistory) > 100) {
            array_shift($this->modificationHistory);
        }

        $this->updatedAt = Carbon::now();
    }

    public function getRestrictions(): array
    {
        return $this->restrictions;
    }

    public function getForbiddenAreas(): array
    {
        return $this->forbiddenAreas;
    }

    public function getSafeAreas(): array
    {
        return $this->safeAreas;
    }

    public function getRecentModificationAttempts(int $limit = 10): array
    {
        return array_slice(array_reverse($this->modificationHistory), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'restrictions_id' => $this->restrictionsId,
            'restrictions_count' => count($this->restrictions),
            'forbidden_areas_count' => count($this->forbiddenAreas),
            'safe_areas_count' => count($this->safeAreas),
            'modification_attempts_count' => count($this->modificationHistory),
            'recent_attempts' => $this->getRecentModificationAttempts(5),
            'restrictions' => $this->restrictions,
            'forbidden_areas' => $this->forbiddenAreas,
            'safe_areas' => $this->safeAreas,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
