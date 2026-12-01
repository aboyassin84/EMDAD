<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use App\Support\Permissions\PermissionRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(PermissionRegistry $registry): void
    {
        $stored = $registry->storedPermissions();
        $legacyReportUsers = DB::table('permission_user')
            ->whereIn('permission_id', Permission::where('name', 'reports.view')->pluck('id'))
            ->pluck('user_id');

        foreach ($stored as $name => $attributes) {
            Permission::updateOrCreate(['name' => $name], $attributes);
        }

        if ($legacyReportUsers->isNotEmpty()) {
            $reportIds = Permission::whereIn('name', [
                'reports_project.view',
                'reports_invoices.view',
                'reports_items.view',
            ])->pluck('id');

            foreach ($legacyReportUsers as $userId) {
                $user = User::find($userId);
                if ($user) {
                    $user->permissions()->syncWithoutDetaching($reportIds);
                }
            }
        }

        $remove = Permission::whereNotIn('name', array_keys($stored))->pluck('id');
        if ($remove->isNotEmpty()) {
            DB::table('permission_user')->whereIn('permission_id', $remove)->delete();
            Permission::whereIn('id', $remove)->delete();
        }

        $ownerNames = array_keys($registry->ownerOnly());
        $ownerIds = Permission::whereIn('name', $ownerNames)->pluck('id');
        $sharedIds = Permission::whereNotIn('name', $ownerNames)->pluck('id');

        User::where('role', 'admin')->each(function (User $user) use ($sharedIds, $ownerIds, $registry) {
            $ids = $registry->isOwner($user) ? $sharedIds->merge($ownerIds) : $sharedIds;
            $user->permissions()->sync($ids);
        });
    }
}
