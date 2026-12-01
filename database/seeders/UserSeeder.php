<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'aboyassin.coding@gmail.com')],
            [
                'name' => env('ADMIN_NAME', 'الادمن'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'status' => 'active',
                'role' => 'admin',
            ]
        );

        if ($user->role !== 'admin') {
            $user->update(['role' => 'admin', 'status' => 'active']);
        }

        $user->permissions()->sync(Permission::pluck('id'));
    }
}
