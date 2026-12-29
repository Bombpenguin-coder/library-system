<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleId = $request->query('role_id');
        $archived = $request->boolean('archived');
        $hasSoftDeletes = in_array(
            \Illuminate\Database\Eloquent\SoftDeletes::class,
            class_uses_recursive(User::class),
            true
        );

        $users = User::query()
            ->when($hasSoftDeletes && $archived, fn ($query) => $query->onlyTrashed())
            ->with('role')
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('name', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($roleId, fn ($query) => $query->where('role_id', $roleId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::query()->orderBy('name')->get();

        $counts = [
            'total' => User::query()->count(),
            'head' => User::query()->whereHas('role', fn ($q) => $q->where('slug', 'head-librarian'))->count(),
            'assistant' => User::query()->whereHas('role', fn ($q) => $q->where('slug', 'assistant-librarian'))->count(),
            'archived' => $hasSoftDeletes ? User::onlyTrashed()->count() : 0,
        ];

        return view('users.index', compact(
            'users',
            'roles',
            'search',
            'roleId',
            'archived',
            'hasSoftDeletes',
            'counts'
        ));
    }

    public function create(): View
    {
        return view('users.form', [
            'userRecord' => null,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'role_id' => ['required', Rule::exists('roles', 'id')->whereNull('deleted_at')],
            'password' => ['required', 'confirmed', Password::min(8)],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => $validated['email'] ?? null,
            'role_id' => (int) $validated['role_id'],
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'must_change_password')) {
            $payload['must_change_password'] = $request->boolean('must_change_password', true);
        }

        if (Schema::hasColumn('users', 'status')) {
            $payload['status'] = 'active';
        }

        $userRecord = User::query()->create($payload);

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'user.created',
                'users',
                $userRecord->id,
                null,
                $userRecord->only(['name', 'username', 'email', 'role_id'])
            );
        }

        return redirect()
            ->route('users.index')
            ->with('status', "Staff account \"{$userRecord->username}\" created.");
    }

    public function edit(User $user): View
    {
        return view('users.form', [
            'userRecord' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', Rule::exists('roles', 'id')->whereNull('deleted_at')],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        // Prevent locking out the last Head Librarian when demoting
        $headRoleId = Role::query()->where('slug', 'head-librarian')->value('id');
        if ($headRoleId && (int) $user->role_id === (int) $headRoleId && (int) $validated['role_id'] !== (int) $headRoleId) {
            $otherHeads = User::query()
                ->where('role_id', $headRoleId)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherHeads === 0) {
                return back()
                    ->withErrors(['role_id' => 'Cannot change the role of the last Head Librarian account.'])
                    ->withInput();
            }
        }

        $old = $user->only(['name', 'username', 'email', 'role_id']);

        $payload = [
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => $validated['email'] ?? null,
            'role_id' => (int) $validated['role_id'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if (Schema::hasColumn('users', 'must_change_password')) {
            $payload['must_change_password'] = $request->boolean('must_change_password');
        }

        $user->update($payload);

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'user.updated',
                'users',
                $user->id,
                $old,
                $user->only(['name', 'username', 'email', 'role_id'])
            );
        }

        return redirect()
            ->route('users.index')
            ->with('status', "Staff account \"{$user->username}\" updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'You cannot archive your own signed-in account.');
        }

        $headRoleId = Role::query()->where('slug', 'head-librarian')->value('id');
        if ($headRoleId && (int) $user->role_id === (int) $headRoleId) {
            $otherHeads = User::query()
                ->where('role_id', $headRoleId)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherHeads === 0) {
                return back()->with('error', 'Cannot archive the last Head Librarian account.');
            }
        }

        $username = $user->username;
        $user->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record('user.archived', 'users', $user->id);
        }

        return redirect()
            ->route('users.index')
            ->with('status', "Staff account \"{$username}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        if (class_exists(AuditLog::class)) {
            AuditLog::record('user.restored', 'users', $user->id);
        }

        return redirect()
            ->route('users.index', ['archived' => 1])
            ->with('status', "Staff account \"{$user->username}\" restored.");
    }
}
