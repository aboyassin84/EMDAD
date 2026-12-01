<?php

namespace App\Http\Middleware;

use App\Support\Permissions\PermissionRegistry;
use Closure;
use Illuminate\Support\Facades\Auth;

class PermissionMiddleware
{
    public function handle($request, Closure $next, ...$permissions)
    {
        $user = Auth::user();
        $route = $request->route();

        if ($user && $route) {
            $registry = app(PermissionRegistry::class);

            foreach ($permissions as $permission) {
                foreach (explode('|', (string) $permission) as $name) {
                    $name = trim($name);
                    if ($name !== '' && $registry->isOwnerOnly($name) && !$registry->isOwner($user)) {
                        abort(403, 'هذه الصفحة خاصة بمالك النظام.');
                    }
                }
            }

            $resolution = $registry->resolveRoute($route);

            if ($resolution['type'] === 'public') {
                return $next($request);
            }

            if ($resolution['type'] === 'module') {
                if ($registry->allows($user, $resolution['module'], $resolution['action'])) {
                    return $next($request);
                }

                $module = $registry->module($resolution['module']);
                $action = $resolution['effective'] ?? $resolution['action'];
                $actionLabel = $registry->actionLabels()[$action] ?? $resolution['action'];
                abort(403, "ليس لديك صلاحية {$actionLabel} في شاشة {$module['label']}.");
            }
        }

        $names = [];
        foreach ($permissions as $permission) {
            foreach (explode('|', (string) $permission) as $name) {
                $name = trim($name);
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        if (!$user || $names === [] || !$user->hasAnyPermission($names)) {
            abort(403, 'ليس لديك صلاحية الوصول لهذه الصفحة');
        }

        return $next($request);
    }
}
