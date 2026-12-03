<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create roles if they don't exist
        $roles = [
            [
                'name' => 'super_admin',
                'display_name' => 'Super Administrator',
                'description' => 'Full system access with all permissions',
            ],
            [
                'name' => 'legislative_officer',
                'display_name' => 'Legislative Officer',
                'description' => 'Can manage hearings, stakeholders, and legislative processes',
            ],
            [
                'name' => 'staff_member',
                'display_name' => 'Staff Member',
                'description' => 'Basic access for administrative tasks',
            ],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(
                ['name' => $roleData['name']], // match by name only
                $roleData // data to create if not found
            );
        }

        // Get the super admin role
        $superAdminRole = Role::where('name', 'super_admin')->first();

        // Create demo Super Administrator if not exists
        if (! User::where('email', 'thacoj@gmail.com')->exists()) {
            User::create([
                'name' => 'Super Administrator',
                'email' => 'thacoj@gmail.com',
                'password' => bcrypt('password'),
                'role_id' => $superAdminRole->id,
                'is_active' => true,
            ]);
        }

        if (! User::where('email', 'obetlanmardelatorre.14@gmail.com')->exists()) {
            User::create([
                'name' => 'Super Administrator',
                'email' => 'obetlanmardelatorre.14@gmail.com',
                'password' => bcrypt('password'),
                'role_id' => $superAdminRole->id,
                'is_active' => true,
            ]);
        }

        // Optional: create a few test users for each role (commented out)
        // User::factory(5)->create([
        //     'role_id' => Role::where('name', 'legislative_officer')->first()->id,
        //     'is_active' => true,
        // ]);
        // User::factory(5)->create([
        //     'role_id' => Role::where('name', 'staff_member')->first()->id,
        //     'is_active' => true,
        // ]);
    }
}