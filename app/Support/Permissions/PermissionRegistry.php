<?php

namespace App\Support\Permissions;

use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

class PermissionRegistry
{
    private const CONTROLLER_NAMESPACE = 'App\\Http\\Controllers\\';

    private array $config;

    private array $legacy = [];

    private array $routeCache = [];

    public function __construct()
    {
        $this->config = config('permission_modules');

        foreach ($this->config['modules'] as $module => $definition) {
            foreach ($definition['legacy'] ?? [] as $name => $actions) {
                foreach ((array) $actions as $action) {
                    $this->legacy[$name][] = [$module, $action];
                }
            }
        }
    }

    public function modules(): array
    {
        return $this->config['modules'];
    }

    public function module(string $module): ?array
    {
        return $this->config['modules'][$module] ?? null;
    }

    public function actionLabels(): array
    {
        return $this->config['actions'];
    }

    public function groups(): array
    {
        return $this->config['groups'];
    }

    public function specials(): array
    {
        return $this->config['specials'];
    }

    public function actionsFor(string $module): array
    {
        $declared = $this->config['modules'][$module]['actions'] ?? [];

        return array_values(array_intersect(array_keys($this->config['actions']), ['view', ...$declared]));
    }

    public static function abilityName(string $module, string $action): string
    {
        return "{$module}.{$action}";
    }

    public function storedPermissions(): array
    {
        $rows = [];

        foreach ($this->config['modules'] as $module => $definition) {
            foreach ($this->actionsFor($module) as $action) {
                $rows[self::abilityName($module, $action)] = [
                    'label' => $definition['label'] . ' — ' . $this->config['actions'][$action],
                    'group_name' => $definition['group'],
                    'module' => $module,
                    'action' => $action,
                ];
            }
        }

        foreach ($this->config['specials'] as $name => $label) {
            $rows[$name] = [
                'label' => $label,
                'group_name' => 'صلاحيات خاصة',
                'module' => null,
                'action' => null,
            ];
        }

        foreach ($this->config['owner_only'] as $name => $label) {
            $rows[$name] = [
                'label' => $label,
                'group_name' => 'صلاحيات خاصة',
                'module' => null,
                'action' => null,
            ];
        }

        return $rows;
    }

    public function isOwnerOnly(string $name): bool
    {
        return isset($this->config['owner_only'][$name]);
    }

    public function ownerOnly(): array
    {
        return $this->config['owner_only'];
    }

    public function effectiveAction(string $module, string $action): ?string
    {
        $available = $this->actionsFor($module);

        if (in_array($action, $available, true)) {
            return $action;
        }

        return match ($action) {
            'print', 'export' => 'view',
            'delete', 'approve', 'create' => in_array('update', $available, true) ? 'update' : (in_array('create', $available, true) ? 'create' : null),
            default => null,
        };
    }

    public function resolveRoute(Route $route): array
    {
        $key = spl_object_id($route);

        return $this->routeCache[$key] ??= $this->computeResolution($route);
    }

    private function computeResolution(Route $route): array
    {
        foreach ($this->config['public'] as $pattern) {
            if ($this->routeMatches($pattern, $route)) {
                return ['type' => 'public'];
            }
        }

        $module = $this->moduleByRoutes($route) ?? $this->moduleByController($route);

        if ($module === null) {
            return ['type' => 'unmapped'];
        }

        $action = $this->actionFor($module, $route);

        return [
            'type' => 'module',
            'module' => $module,
            'action' => $action,
            'effective' => $this->effectiveAction($module, $action),
        ];
    }

    private function moduleByRoutes(Route $route): ?string
    {
        foreach ($this->config['modules'] as $module => $definition) {
            foreach ($definition['routes'] ?? [] as $pattern) {
                if ($this->routeMatches($pattern, $route)) {
                    return $module;
                }
            }
        }

        return null;
    }

    private function moduleByController(Route $route): ?string
    {
        $controller = $this->controllerName($route);
        if ($controller === null) {
            return null;
        }

        foreach ($this->config['modules'] as $module => $definition) {
            if (in_array($controller, $definition['controllers'] ?? [], true)) {
                return $module;
            }
        }

        return null;
    }

    private function actionFor(string $module, Route $route): string
    {
        $method = $route->getActionMethod();
        $verb = collect($route->methods())->reject(fn ($item) => $item === 'HEAD')->first() ?? 'GET';
        $haystack = $method . ' ' . ($route->getName() ?? $route->uri());

        if ($verb === 'GET') {
            return match (true) {
                (bool) preg_match('/export|excel/i', $haystack) => 'export',
                (bool) preg_match('/print|pdf/i', $haystack) => 'print',
                $method === 'create' => 'create',
                $method === 'edit' => 'update',
                default => 'view',
            };
        }

        if ($verb === 'DELETE' || preg_match('/^(destroy|delete)/i', $method)) {
            return 'delete';
        }

        if (preg_match('/^(approve|reject)/i', $method)) {
            return 'approve';
        }

        if ($verb === 'POST' && (preg_match('/^(store|add|create)/i', $method) || str_ends_with($method, 'Store'))) {
            return 'create';
        }

        return 'update';
    }

    private function routeMatches(string $pattern, Route $route): bool
    {
        if (str_starts_with($pattern, 'uri:')) {
            return Str::is(substr($pattern, 4), $route->uri());
        }

        $name = $route->getName();

        return $name !== null && Str::is($pattern, $name);
    }

    private function controllerName(Route $route): ?string
    {
        $class = $route->getControllerClass();

        if (!$class || !str_starts_with($class, self::CONTROLLER_NAMESPACE)) {
            return null;
        }

        return substr($class, strlen(self::CONTROLLER_NAMESPACE));
    }

    public static function isSuperAdmin(User $user): bool
    {
        return ($user->role ?? null) === 'admin';
    }

    public function isOwner(User $user): bool
    {
        return (int) $user->id === (int) ($this->config['owner_user_id'] ?? 1);
    }

    public function allows(User $user, string $module, string $action): bool
    {
        if (!isset($this->config['modules'][$module])) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        $effective = $this->effectiveAction($module, $action);

        return $effective !== null && $user->hasPermissionName(self::abilityName($module, $effective));
    }

    public function check(User $user, string $ability): ?bool
    {
        if (isset($this->config['owner_only'][$ability])) {
            return $this->isOwner($user);
        }

        if (str_contains($ability, '.')) {
            [$module, $action] = explode('.', $ability, 2);
            if (isset($this->config['modules'][$module], $this->config['actions'][$action])) {
                return $this->allows($user, $module, $action);
            }
        }

        if (isset($this->legacy[$ability])) {
            foreach ($this->legacy[$ability] as [$module, $action]) {
                if ($this->allows($user, $module, $action)) {
                    return true;
                }
            }

            return false;
        }

        if (isset($this->config['contextual'][$ability])) {
            return $this->allowsInCurrentScreen($user, $this->config['contextual'][$ability]);
        }

        if (isset($this->config['specials'][$ability])) {
            return self::isSuperAdmin($user) || $user->hasPermissionName($ability);
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $user->hasPermissionName($ability) ?: null;
    }

    private function allowsInCurrentScreen(User $user, string $action): bool
    {
        $route = request()->route();
        $resolution = $route instanceof Route ? $this->resolveRoute($route) : ['type' => 'unmapped'];

        if (($resolution['type'] ?? null) === 'module') {
            return $this->allows($user, $resolution['module'], $action);
        }

        foreach (array_keys($this->config['modules']) as $module) {
            if (in_array($action, $this->actionsFor($module), true) && $this->allows($user, $module, $action)) {
                return true;
            }
        }

        return false;
    }
}
