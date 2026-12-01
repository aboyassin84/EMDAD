<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\User;
use App\Support\Permissions\PermissionRegistry;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function __construct(private PermissionRegistry $registry)
    {
    }

    public function index()
    {
        $actor = auth()->user();
        $isAdmin = PermissionRegistry::isSuperAdmin($actor);
        $ids = Permission::pluck('id', 'name');
        $grantable = $isAdmin ? [] : $actor->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();

        $groups = [];
        foreach ($this->registry->modules() as $module => $definition) {
            $cells = [];
            foreach ($this->registry->actionsFor($module) as $action) {
                $id = $ids[PermissionRegistry::abilityName($module, $action)] ?? null;
                if ($id !== null) {
                    $cells[$action] = [
                        'id' => $id,
                        'locked' => !$isAdmin && !in_array((int) $id, $grantable, true),
                    ];
                }
            }

            if ($cells) {
                $groups[$definition['group']][] = [
                    'key' => $module,
                    'label' => $definition['label'],
                    'cells' => $cells,
                ];
            }
        }

        $specials = [];
        foreach ($this->registry->specials() as $name => $label) {
            if (!isset($ids[$name])) {
                continue;
            }
            $specials[] = [
                'id' => $ids[$name],
                'name' => $name,
                'label' => $label,
                'locked' => !$isAdmin && !in_array((int) $ids[$name], $grantable, true),
                'owner' => false,
            ];
        }

        if ($this->registry->isOwner($actor)) {
            foreach ($this->registry->ownerOnly() as $name => $label) {
                if (!isset($ids[$name])) {
                    continue;
                }
                $specials[] = [
                    'id' => $ids[$name],
                    'name' => $name,
                    'label' => $label,
                    'locked' => true,
                    'owner' => true,
                ];
            }
        }

        $users = User::where('status', 'active')->orderBy('name')->get(['id', 'name', 'email', 'role', 'status']);

        return view('permissions', [
            'groups' => $groups,
            'groupIcons' => $this->registry->groups(),
            'actions' => $this->registry->actionLabels(),
            'specials' => $specials,
            'users' => $users,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function getUserPermissions(User $user)
    {
        if (PermissionRegistry::isSuperAdmin($user) && !PermissionRegistry::isSuperAdmin(auth()->user())) {
            return response()->json(['success' => false, 'message' => 'لا يمكنك عرض صلاحيات المدير.'], 403);
        }

        return response()->json([
            'success' => true,
            'permissions' => $user->permissions()->pluck('permissions.id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    public function updateUserPermissions(Request $request, User $user)
    {
        $actor = auth()->user();

        if (PermissionRegistry::isSuperAdmin($user) && !PermissionRegistry::isSuperAdmin($actor)) {
            return response()->json(['success' => false, 'message' => 'لا يمكنك تعديل صلاحيات المدير.'], 403);
        }

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $submitted = array_values(array_unique(array_map('intval', $request->input('permissions', []))));
        $ownerIds = Permission::whereIn('name', array_keys($this->registry->ownerOnly()))->pluck('id')
            ->map(fn ($id) => (int) $id)->all();
        $submitted = array_values(array_diff($submitted, $ownerIds));

        if (PermissionRegistry::isSuperAdmin($actor)) {
            $final = $submitted;
        } else {
            $grantable = $actor->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();
            $kept = $user->permissions()->pluck('permissions.id')->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => in_array($id, $grantable, true))
                ->all();
            $final = array_values(array_unique([...array_intersect($submitted, $grantable), ...$kept]));
        }

        if ($this->registry->isOwner($user)) {
            $final = array_values(array_unique([...$final, ...$ownerIds]));
        } else {
            $final = array_values(array_diff($final, $ownerIds));
        }

        $user->permissions()->sync($final);

        return response()->json(['success' => true, 'message' => 'تم تحديث صلاحيات المستخدم.']);
    }
}
