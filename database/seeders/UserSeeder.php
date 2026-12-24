<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::first();

        $admin = User::firstOrCreate(
            ['email' => 'admin@iam-manage-it.local'],
            [
                'organization_id' => $organization?->id,
                'name' => 'Administrador',
                'password' => Hash::make('password'),
                'active' => true,
            ]
        );

        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole && ! $admin->hasRole('super_admin')) {
            $admin->roles()->attach($superAdminRole);
        }
    }
}
