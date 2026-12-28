<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    public function index(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        return view('roles.index', compact('roles', 'permissionsByModule'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role = Role::create([
            'slug' => Str::slug($validated['name']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('role.created', 'roles', $role->id, null, [
                'name' => $role->name,
                'slug' => $role->slug,
                'permissions' => $validated['permissions'] ?? [],
            ]);
        }

        return back()->with('status', "Role \"{$role->name}\" created.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $selectedIds = $validated['permissions'] ?? [];

        // Prevent admin from locking themselves out of role management
        if ($request->user()->role_id === $role->id) {
            $managePermId = Permission::where('slug', 'roles.manage')->value('id');
            if ($managePermId && ! in_array($managePermId, $selectedIds)) {
                return back()->withErrors([
                    'permissions' => 'You cannot remove "Manage Roles & Permissions" from your own role.',
                ]);
            }
        }

        $old = [
            'name' => $role->name,
            'description' => $role->description,
            'permissions' => $role->permissions()->pluck('permissions.id')->all(),
        ];

        $role->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($selectedIds);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('role.updated', 'roles', $role->id, $old, [
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => $selectedIds,
            ]);
        }

        return back()->with('status', "Updated permissions for \"{$role->name}\".");
    }
}