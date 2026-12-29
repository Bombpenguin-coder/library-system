@extends('layouts.app')

@php
    $isEdit = isset($userRecord) && $userRecord !== null;
@endphp

@section('title', $isEdit ? 'Edit User' : 'Add User')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div>
            <a href="{{ route('users.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                &larr; Back to Users
            </a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">
                {{ $isEdit ? 'Edit Staff Account' : 'Add Staff Account' }}
            </h1>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $isEdit ? route('users.update', $userRecord) : route('users.store') }}"
              class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="rounded-xl bg-white border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name *</label>
                    <input id="name" name="name" type="text" required
                           value="{{ old('name', $userRecord->name ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1">Username *</label>
                    <input id="username" name="username" type="text" required
                           value="{{ old('username', $userRecord->username ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input id="email" name="email" type="email"
                           value="{{ old('email', $userRecord->email ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="role_id" class="block text-sm font-medium text-slate-700 mb-1">Role *</label>
                    <select id="role_id" name="role_id" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">Select role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) old('role_id', $userRecord->role_id ?? '') === (string) $role->id)>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        Password {{ $isEdit ? '(leave blank to keep current)' : '*' }}
                    </label>
                    <input id="password" name="password" type="password" {{ $isEdit ? '' : 'required' }}
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Confirm Password {{ $isEdit ? '' : '*' }}
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" {{ $isEdit ? '' : 'required' }}
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="must_change_password" value="1"
                               @checked(old('must_change_password', $userRecord->must_change_password ?? ! $isEdit))
                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Require password change on next sign-in
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @include('layouts.btn', [
                    'label' => $isEdit ? 'Save Changes' : 'Create User',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'class' => 'px-6 py-2.5',
                ])
                @include('layouts.btn', [
                    'label' => 'Cancel',
                    'href' => route('users.index'),
                    'variant' => 'secondary',
                    'class' => 'px-5 py-2.5',
                ])
            </div>
        </form>
    </div>
@endsection