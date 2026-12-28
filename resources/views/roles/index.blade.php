@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Roles &amp; Permission Matrix</h1>
            <p class="text-sm text-slate-500">Create staff roles and configure module permissions across AALMS.</p>
        </div>

        <div class="flex items-center gap-2">
            @include('layouts.btn', [
                'label' => 'Back to Users',
                'href' => route('users.index'),
                'variant' => 'secondary',
                'class' => 'text-xs px-4 py-2',
            ])
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="space-y-6">
        <!-- Create New Role -->
        <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Create Role</h2>

            <form method="POST" action="{{ route('roles.store') }}" class="space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="role_name" class="block text-sm font-medium text-slate-700 mb-1">Role Name *</label>
                        <input id="role_name" name="name" type="text" required
                               value="{{ old('name') }}"
                               placeholder="e.g., Circulation Clerk"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="role_description" class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                        <input id="role_description" name="description" type="text"
                               value="{{ old('description') }}"
                               placeholder="Short summary of role responsibilities"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase text-slate-500">Allowed Permissions</p>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($permissionsByModule as $module => $perms)
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="mb-2 text-xs font-semibold uppercase text-slate-600">{{ $module ?: 'general' }}</p>
                                <div class="space-y-1.5">
                                    @foreach ($perms as $perm)
                                        <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                   @checked(in_array($perm->id, old('permissions', [])))
                                                   class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>
                                                <span class="font-medium text-slate-900">{{ $perm->name }}</span>
                                                <code class="block text-[11px] text-slate-400">{{ $perm->slug }}</code>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    @include('layouts.btn', [
                        'label' => 'Save Role',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'class' => 'text-xs px-5 py-2',
                    ])
                </div>
            </form>
        </section>

        <!-- Existing Roles Matrix -->
        <section class="space-y-4">
            @foreach ($roles as $role)
                <form method="POST" action="{{ route('roles.update', $role) }}"
                      class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex flex-wrap items-center gap-3 flex-1 min-w-0">
                            <input name="name" type="text" value="{{ $role->name }}" required
                                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            <input name="description" type="text" value="{{ $role->description }}"
                                   placeholder="Description"
                                   class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 whitespace-nowrap">
                            {{ $role->users_count }} assigned user(s)
                        </span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($permissionsByModule as $module => $perms)
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="mb-2 text-xs font-semibold uppercase text-slate-600">{{ $module ?: 'general' }}</p>
                                <div class="space-y-1.5">
                                    @foreach ($perms as $perm)
                                        <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                   @checked($role->permissions->contains('id', $perm->id))
                                                   class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>
                                                <span class="font-medium text-slate-900">{{ $perm->name }}</span>
                                                <code class="block text-[11px] text-slate-400">{{ $perm->slug }}</code>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-end">
                        @include('layouts.btn', [
                            'label' => 'Update ' . $role->name,
                            'type' => 'submit',
                            'variant' => 'primary',
                            'class' => 'text-xs px-4 py-2',
                        ])
                    </div>
                </form>
            @endforeach
        </section>
    </div>
@endsection