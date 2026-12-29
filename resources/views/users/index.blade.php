@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">User Maintenance</h1>
            <p class="text-sm text-slate-500">Manage Head Librarian and Assistant Librarian accounts and assigned roles.</p>
        </div>

        <div class="flex items-center gap-3">
            @if($hasSoftDeletes)
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
                    <a href="{{ route('users.index') }}"
                       class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        Active
                    </a>
                    <a href="{{ route('users.index', ['archived' => 1]) }}"
                       class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        Archived
                    </a>
                </div>
            @endif

            @if(! $archived)
                @include('layouts.btn', [
                    'label' => '+ Add User',
                    'href' => route('users.create'),
                    'variant' => 'primary',
                    'class' => 'text-xs px-4 py-2',
                ])
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Active Accounts</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $counts['total'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Head Librarians</p>
            <p class="mt-1 text-2xl font-bold text-indigo-700">{{ $counts['head'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Assistant Librarians</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $counts['assistant'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Archived</p>
            <p class="mt-1 text-2xl font-bold text-slate-600">{{ $counts['archived'] }}</p>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-2 flex-1">
                @if($archived)
                    <input type="hidden" name="archived" value="1">
                @endif

                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Search name, username, or email..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                <select name="role_id"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
                    Filter
                </button>

                @if($search !== '' || $roleId)
                    <a href="{{ route('users.index', $archived ? ['archived' => 1] : []) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                        Clear
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500 whitespace-nowrap">{{ $users->total() }} {{ $archived ? 'archived' : 'active' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Username</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Role</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $account)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $account->name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $account->username }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $account->email ?: '—' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-700">{{ $account->role?->name ?? '—' }}</td>
                            <td class="px-5 py-3">
                                @include('layouts.status-badge', [
                                    'status' => $archived ? 'archived' : 'available',
                                    'label' => $archived ? 'Archived' : 'Active',
                                ])
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if($archived && $hasSoftDeletes)
                                    <form method="POST" action="{{ route('users.restore', $account->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('users.edit', $account) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                        Edit
                                    </a>
                                    @if(auth()->id() !== $account->id)
                                        <form method="POST" action="{{ route('users.destroy', $account) }}" class="inline"
                                              onsubmit="return confirm('Archive account {{ $account->username }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                                Archive
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} staff accounts matched your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
