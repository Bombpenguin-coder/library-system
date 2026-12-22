<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $headRole = Role::withTrashed()->updateOrCreate(
            ['slug' => 'head-librarian'],
            [
                'name' => 'Head Librarian',
                'description' => 'Full administrative access to all library modules, settings, and logs.',
                'deleted_at' => null,
            ]
        );

        $assistantRole = Role::withTrashed()->updateOrCreate(
            ['slug' => 'assistant-librarian'],
            [
                'name' => 'Assistant Librarian',
                'description' => 'Day-to-day cataloging, borrowing, returning, inquiry, inventory, and reporting access.',
                'deleted_at' => null,
            ]
        );

        $permissions = [
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'dashboard'],

            ['slug' => 'users.manage', 'name' => 'Manage Staff Users', 'module' => 'access'],
            ['slug' => 'roles.manage', 'name' => 'Manage Roles & Permissions', 'module' => 'access'],

            ['slug' => 'academics.manage', 'name' => 'Manage Departments, Grade Levels & Sections', 'module' => 'academics'],

            ['slug' => 'borrowers.view', 'name' => 'View Borrowers', 'module' => 'borrowers'],
            ['slug' => 'borrowers.manage', 'name' => 'Create & Update Borrowers', 'module' => 'borrowers'],
            ['slug' => 'borrowers.import', 'name' => 'Import Borrowers (SGK)', 'module' => 'borrowers'],

            ['slug' => 'books.view', 'name' => 'View & Search Catalog', 'module' => 'catalog'],
            ['slug' => 'books.manage', 'name' => 'Create & Update Books', 'module' => 'catalog'],
            ['slug' => 'copies.manage', 'name' => 'Manage Accession Copies', 'module' => 'catalog'],
            ['slug' => 'lookups.manage', 'name' => 'Manage Categories, Authors & Publishers', 'module' => 'catalog'],

            ['slug' => 'loans.view', 'name' => 'View Borrowing Records', 'module' => 'circulation'],
            ['slug' => 'loans.checkout', 'name' => 'Process Book Borrowing', 'module' => 'circulation'],
            ['slug' => 'loans.return', 'name' => 'Process Book Returns', 'module' => 'circulation'],
            ['slug' => 'loans.renew', 'name' => 'Renew Borrowed Books', 'module' => 'circulation'],

            ['slug' => 'inventory.manage', 'name' => 'Conduct Physical Inventory', 'module' => 'inventory'],

            ['slug' => 'fines.view', 'name' => 'View Fines & Payments', 'module' => 'fines'],
            ['slug' => 'fines.manage', 'name' => 'Assess Fines & Record Payments', 'module' => 'fines'],
            ['slug' => 'fines.waive', 'name' => 'Waive Fines', 'module' => 'fines'],

            ['slug' => 'reports.view', 'name' => 'View Reports', 'module' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Print & Export Reports', 'module' => 'reports'],

            ['slug' => 'notifications.view', 'name' => 'View Notification Logs', 'module' => 'notifications'],
            ['slug' => 'notifications.send', 'name' => 'Send Due & Overdue Notices', 'module' => 'notifications'],

            ['slug' => 'settings.manage', 'name' => 'Manage Library Settings', 'module' => 'utilities'],
            ['slug' => 'audit_logs.view', 'name' => 'View Audit Logs', 'module' => 'utilities'],
            ['slug' => 'backups.manage', 'name' => 'Generate Database Backups', 'module' => 'utilities'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug']],
                [
                    'name' => $permission['name'],
                    'module' => $permission['module'],
                ]
            );
        }

        $assistantSlugs = [
            'dashboard.view',
            'borrowers.view',
            'borrowers.manage',
            'books.view',
            'books.manage',
            'copies.manage',
            'lookups.manage',
            'loans.view',
            'loans.checkout',
            'loans.return',
            'loans.renew',
            'inventory.manage',
            'fines.view',
            'reports.view',
            'reports.export',
            'notifications.view',
            'notifications.send',
        ];

        $headRole->permissions()->sync(Permission::query()->pluck('id'));
        $assistantRole->permissions()->sync(
            Permission::query()->whereIn('slug', $assistantSlugs)->pluck('id')
        );
    }
}