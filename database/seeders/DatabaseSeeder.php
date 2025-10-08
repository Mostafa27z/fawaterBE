<?php

namespace Modules\Auth\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Auth\Models\Role;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'super_admin',
                'description' => 'Super Administrator with full system access',
            ],
            [
                'name' => 'admin',
                'description' => 'Administrator with limited management access',
            ],
            [
                'name' => 'corporate',
                'description' => 'Corporate user',
            ],
            [
                'name' => 'moderator',
                'description' => 'Moderator user',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                ['description' => $role['description']]
            );
        }
    }
}