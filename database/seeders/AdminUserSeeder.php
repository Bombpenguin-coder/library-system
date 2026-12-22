<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $headRole = Role::query()->where('slug', 'head-librarian')->firstOrFail();

        User::withTrashed()->firstOrCreate(
            ['username' => 'librarian_admin'],
            [
                'role_id' => $headRole->id,
                'name' => 'Head Librarian',
                'email' => null,
                'password' => 'Admin@12345',
                'is_active' => true,
                'must_change_password' => true,
            ]
        );
    }
}