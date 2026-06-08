<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->firstOrFail();
        $adminRole = Role::where('tenant_id', $tenant->id)->where('name', 'admin')->firstOrFail();

        $user = User::firstOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'admin@iregen.local'],
            [
                'name'      => 'Administrator',
                'password'  => Hash::make('password'),
                'is_active' => true,
            ]
        );

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name'  => 'System Administrator',
                'department' => 'IT',
                'role_id'    => $adminRole->id,
            ]
        );
    }
}
