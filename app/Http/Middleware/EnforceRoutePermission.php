<?php

namespace App\Http\Middleware;

use App\Support\Permissions\PermissionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnforceRoutePermission
{
    public function __construct(private PermissionRegistry $registry)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $route = $request->route();

        if (!$user || !$route instanceof Route || !$this->requiresAuth($route)) {
            return $next($request);
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (!is_string($middleware) || !str_starts_with($middleware, 'permission:')) {
                continue;
            }
            foreach (explode('|', substr($middleware, strlen('permission:'))) as $name) {
                $name = trim($name);
                if ($name !== '' && $this->registry->isOwnerOnly($name) && !$this->registry->isOwner($user)) {
                    return $this->deny($request, 'هذه الصفحة خاصة بمالك النظام.');
                }
            }
        }

        $resolution = $this->registry->resolveRoute($route);

        if ($resolution['type'] === 'public') {
            return $next($request);
        }

        if ($resolution['type'] === 'unmapped') {
            Log::warning('Route without permission mapping', [
                'route' => $route->getName(),
                'uri' => $route->uri(),
                'action' => $route->getActionName(),
            ]);

            if (PermissionRegistry::isSuperAdmin($user)) {
                return $next($request);
            }

            return $this->deny($request, 'هذه الصفحة غير مربوطة بصلاحية.');
        }

        $module = $this->registry->module($resolution['module']);
        $action = $resolution['effective'] ?? $resolution['action'];
        $actionLabel = $this->registry->actionLabels()[$action] ?? $resolution['action'];

        if (! $this->allowsRoute($user, $route, $resolution)) {
            return $this->deny($request, "ليس لديك صلاحية {$actionLabel} في شاشة {$module['label']}.");
        }

        return $next($request);
    }

    private function allowsRoute($user, Route $route, array $resolution): bool
    {
        if ($this->registry->allows($user, $resolution['module'], $resolution['action'])) {
            return true;
        }

        $name = $route->getName();
        if (in_array($name, ['quick.categories', 'quick.suppliers', 'suppliers.duplicates'], true)) {
            return $this->registry->allows($user, 'claims', 'create')
                || $this->registry->allows($user, 'suppliers', 'create')
                || $this->registry->allows($user, 'purchase_invoices', 'create')
                || $this->registry->allows($user, 'categories', 'create');
        }

        return false;
    }

    private function requiresAuth(Route $route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && ($middleware === 'auth' || str_starts_with($middleware, 'auth:'))) {
                return true;
            }
        }

        return false;
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        abort(403, $message);
    }
}
