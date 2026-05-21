<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PermissionMatrix
{
    protected string $matrixId;
    protected array $permissions;
    protected array $roles;
    protected array $permissionChecks;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_CEO_AGENT = 'ceo_agent';
    public const ROLE_FINANCE_AGENT = 'finance_agent';
    public const ROLE_GROWTH_AGENT = 'growth_agent';
    public const ROLE_DESIGNER_AGENT = 'designer_agent';
    public const ROLE_INVENTORY_AGENT = 'inventory_agent';
    public const ROLE_DATA_MINER_AGENT = 'data_miner_agent';
    public const ROLE_EXECUTION_ENGINE = 'execution_engine';
    public const ROLE_EVOLUTION_ENGINE = 'evolution_engine';

    public const RESOURCE_STRIPE = 'stripe';
    public const RESOURCE_ADVERTISING = 'advertising';
    public const RESOURCE_PROMPT = 'prompt';
    public const RESOURCE_WORKFLOW = 'workflow';
    public const RESOURCE_PRICING = 'pricing';
    public const RESOURCE_INVENTORY = 'inventory';
    public const RESOURCE_DESIGN = 'design';
    public const RESOURCE_MODEL = 'model';
    public const RESOURCE_CRAWLING = 'crawling';
    public const RESOURCE_EMAIL = 'email';

    public const ACTION_READ = 'read';
    public const ACTION_WRITE = 'write';
    public const ACTION_EXECUTE = 'execute';
    public const ACTION_DELETE = 'delete';
    public const ACTION_MODIFY = 'modify';

    public function __construct()
    {
        $this->matrixId = uniqid('permission_matrix_', true);
        $this->permissions = $this->getDefaultPermissions();
        $this->roles = $this->getDefaultRoles();
        $this->permissionChecks = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadFromCache();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function getDefaultRoles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Full system access',
                'hierarchy_level' => 100,
            ],
            self::ROLE_CEO_AGENT => [
                'name' => 'CEO Agent',
                'description' => 'Strategic decision making',
                'hierarchy_level' => 90,
            ],
            self::ROLE_FINANCE_AGENT => [
                'name' => 'Finance Agent',
                'description' => 'Financial operations',
                'hierarchy_level' => 70,
            ],
            self::ROLE_GROWTH_AGENT => [
                'name' => 'Growth Agent',
                'description' => 'Marketing and growth',
                'hierarchy_level' => 60,
            ],
            self::ROLE_DESIGNER_AGENT => [
                'name' => 'Designer Agent',
                'description' => 'Design generation',
                'hierarchy_level' => 50,
            ],
            self::ROLE_INVENTORY_AGENT => [
                'name' => 'Inventory Agent',
                'description' => 'Inventory management',
                'hierarchy_level' => 55,
            ],
            self::ROLE_DATA_MINER_AGENT => [
                'name' => 'Data Miner Agent',
                'description' => 'Data crawling and mining',
                'hierarchy_level' => 45,
            ],
            self::ROLE_EXECUTION_ENGINE => [
                'name' => 'Execution Engine',
                'description' => 'Task execution',
                'hierarchy_level' => 40,
            ],
            self::ROLE_EVOLUTION_ENGINE => [
                'name' => 'Evolution Engine',
                'description' => 'System evolution',
                'hierarchy_level' => 80,
            ],
        ];
    }

    protected function getDefaultPermissions(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => [
                self::RESOURCE_STRIPE => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_ADVERTISING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_PROMPT => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_WORKFLOW => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_PRICING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_INVENTORY => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_DESIGN => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_MODEL => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_CRAWLING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
                self::RESOURCE_EMAIL => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_DELETE, self::ACTION_MODIFY],
            ],
            self::ROLE_CEO_AGENT => [
                self::RESOURCE_STRIPE => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_ADVERTISING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_PROMPT => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_MODIFY],
                self::RESOURCE_WORKFLOW => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_PRICING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_INVENTORY => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_DESIGN => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_MODEL => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_CRAWLING => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_EMAIL => [self::ACTION_READ, self::ACTION_EXECUTE],
            ],
            self::ROLE_FINANCE_AGENT => [
                self::RESOURCE_STRIPE => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE],
                self::RESOURCE_ADVERTISING => [self::ACTION_READ, self::ACTION_MODIFY],
                self::RESOURCE_PRICING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_INVENTORY => [self::ACTION_READ],
            ],
            self::ROLE_GROWTH_AGENT => [
                self::RESOURCE_ADVERTISING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_DESIGN => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_EMAIL => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE],
                self::RESOURCE_CRAWLING => [self::ACTION_READ, self::ACTION_EXECUTE],
            ],
            self::ROLE_DESIGNER_AGENT => [
                self::RESOURCE_DESIGN => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_INVENTORY => [self::ACTION_READ],
            ],
            self::ROLE_INVENTORY_AGENT => [
                self::RESOURCE_INVENTORY => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE, self::ACTION_MODIFY],
                self::RESOURCE_CRAWLING => [self::ACTION_READ, self::ACTION_EXECUTE],
            ],
            self::ROLE_DATA_MINER_AGENT => [
                self::RESOURCE_CRAWLING => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_EXECUTE],
            ],
            self::ROLE_EXECUTION_ENGINE => [
                self::RESOURCE_WORKFLOW => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_INVENTORY => [self::ACTION_READ, self::ACTION_EXECUTE],
                self::RESOURCE_DESIGN => [self::ACTION_READ, self::ACTION_EXECUTE],
            ],
            self::ROLE_EVOLUTION_ENGINE => [
                self::RESOURCE_PROMPT => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_MODIFY],
                self::RESOURCE_WORKFLOW => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_MODIFY],
                self::RESOURCE_MODEL => [self::ACTION_READ, self::ACTION_WRITE, self::ACTION_MODIFY],
            ],
        ];
    }

    public function checkPermission(string $agentId, string $action, string $resource): array
    {
        $role = $this->getAgentRole($agentId);

        if (!$role) {
            return [
                'allowed' => false,
                'reason' => 'Agent role not found',
                'agent_id' => $agentId,
                'action' => $action,
                'resource' => $resource,
                'permission_score' => 0.0,
            ];
        }

        if (!isset($this->permissions[$role])) {
            return [
                'allowed' => false,
                'reason' => 'Role has no permissions defined',
                'agent_id' => $agentId,
                'role' => $role,
                'action' => $action,
                'resource' => $resource,
                'permission_score' => 0.0,
            ];
        }

        if (!isset($this->permissions[$role][$resource])) {
            return [
                'allowed' => false,
                'reason' => 'Role has no access to this resource',
                'agent_id' => $agentId,
                'role' => $role,
                'action' => $action,
                'resource' => $resource,
                'permission_score' => 0.0,
            ];
        }

        $allowedActions = $this->permissions[$role][$resource];
        $allowed = in_array($action, $allowedActions);

        $roleHierarchy = $this->roles[$role]['hierarchy_level'] ?? 0;
        $permissionScore = $allowed ? ($roleHierarchy / 100) : 0.0;

        $result = [
            'allowed' => $allowed,
            'agent_id' => $agentId,
            'role' => $role,
            'action' => $action,
            'resource' => $resource,
            'allowed_actions' => $allowedActions,
            'permission_score' => $permissionScore,
            'checked_at' => Carbon::now()->toDateTimeString(),
        ];

        if (!$allowed) {
            $result['reason'] = "Action {$action} not allowed for role {$role} on resource {$resource}";
        }

        $this->recordPermissionCheck($result);

        return $result;
    }

    protected function getAgentRole(string $agentId): ?string
    {
        $roleMap = [
            'ceo' => self::ROLE_CEO_AGENT,
            'finance' => self::ROLE_FINANCE_AGENT,
            'growth' => self::ROLE_GROWTH_AGENT,
            'designer' => self::ROLE_DESIGNER_AGENT,
            'inventory' => self::ROLE_INVENTORY_AGENT,
            'data_miner' => self::ROLE_DATA_MINER_AGENT,
            'execution' => self::ROLE_EXECUTION_ENGINE,
            'evolution' => self::ROLE_EVOLUTION_ENGINE,
            'admin' => self::ROLE_SUPER_ADMIN,
        ];

        foreach ($roleMap as $keyword => $role) {
            if (stripos($agentId, $keyword) !== false) {
                return $role;
            }
        }

        return self::ROLE_EXECUTION_ENGINE;
    }

    protected function recordPermissionCheck(array $result): void
    {
        $this->permissionChecks[] = $result;

        if (count($this->permissionChecks) > 1000) {
            array_shift($this->permissionChecks);
        }

        $this->saveToCache();
    }

    public function grantPermission(string $role, string $resource, string $action): array
    {
        if (!isset($this->permissions[$role])) {
            $this->permissions[$role] = [];
        }

        if (!isset($this->permissions[$role][$resource])) {
            $this->permissions[$role][$resource] = [];
        }

        if (!in_array($action, $this->permissions[$role][$resource])) {
            $this->permissions[$role][$resource][] = $action;
            $this->updatedAt = Carbon::now();

            Log::info('[PermissionMatrix] Permission granted', [
                'role' => $role,
                'resource' => $resource,
                'action' => $action,
            ]);
        }

        $this->saveToCache();

        return [
            'success' => true,
            'role' => $role,
            'resource' => $resource,
            'action' => $action,
        ];
    }

    public function revokePermission(string $role, string $resource, string $action): array
    {
        if (isset($this->permissions[$role][$resource])) {
            $index = array_search($action, $this->permissions[$role][$resource]);
            if ($index !== false) {
                array_splice($this->permissions[$role][$resource], $index, 1);
                $this->updatedAt = Carbon::now();

                Log::info('[PermissionMatrix] Permission revoked', [
                    'role' => $role,
                    'resource' => $resource,
                    'action' => $action,
                ]);
            }
        }

        $this->saveToCache();

        return [
            'success' => true,
            'role' => $role,
            'resource' => $resource,
            'action' => $action,
        ];
    }

    public function getRolePermissions(string $role): array
    {
        return $this->permissions[$role] ?? [];
    }

    public function getAllRoles(): array
    {
        return $this->roles;
    }

    public function getPermissionMatrix(): array
    {
        return $this->permissions;
    }

    protected function saveToCache(): void
    {
        Cache::put('permission_matrix:data', [
            'permissions' => $this->permissions,
            'roles' => $this->roles,
            'permission_checks' => $this->permissionChecks,
        ], 86400 * 7);
    }

    protected function loadFromCache(): void
    {
        $data = Cache::get('permission_matrix:data', []);
        $this->permissions = $data['permissions'] ?? $this->permissions;
        $this->roles = $data['roles'] ?? $this->roles;
        $this->permissionChecks = $data['permission_checks'] ?? [];
    }

    public function getRecentChecks(int $limit = 10): array
    {
        return array_slice(array_reverse($this->permissionChecks), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'matrix_id' => $this->matrixId,
            'roles_count' => count($this->roles),
            'resources_count' => count($this->permissions[self::ROLE_SUPER_ADMIN] ?? []),
            'roles' => $this->roles,
            'recent_checks' => $this->getRecentChecks(5),
            'total_checks_count' => count($this->permissionChecks),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
