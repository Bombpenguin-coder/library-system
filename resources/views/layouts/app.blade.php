<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - AALMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    @php
        $user = auth()->user();

        $coreNav = $user ? array_values(array_filter([
            ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            $user->hasPermission('loans.view')
            ? ['label' => 'Transactions', 'href' => route('transactions.index'), 'active' => request()->routeIs('transactions.*')]
            : null,
            $user->hasPermission('reports.view') ? ['label' => 'Printable Reports', 'soon' => true] : null,
        ])) : [];

        $maintenanceNav = $user ? array_values(array_filter([
            $user->hasPermission('books.view') ? ['label' => 'Books & Copies', 'href' => route('books.index'), 'active' => request()->routeIs('books.*')] : null,
            $user->hasPermission('books.view') ? ['label' => 'Accession Inquiry', 'href' => route('copies.index'), 'active' => request()->routeIs('copies.*')] : null,
            $user->hasPermission('lookups.manage') ? ['label' => 'Categories', 'href' => route('categories.index'), 'active' => request()->routeIs('categories.*')] : null,
            $user->hasPermission('lookups.manage') ? ['label' => 'Authors', 'href' => route('authors.index'), 'active' => request()->routeIs('authors.*')] : null,
            $user->hasPermission('lookups.manage') ? ['label' => 'Publishers', 'href' => route('publishers.index'), 'active' => request()->routeIs('publishers.*')] : null,
            $user->hasPermission('borrowers.view') ? ['label' => 'Borrowers', 'href' => route('borrowers.index'), 'active' => request()->routeIs('borrowers.*')] : null,
        ])) : [];

        $adminNav = $user ? array_values(array_filter([
            $user->hasPermission('users.manage')
                ? ['label' => 'Users', 'href' => route('users.index'), 'active' => request()->routeIs('users.*')]
                : null,
            ($user->hasPermission('settings.manage') || $user->hasPermission('audit_logs.view') || $user->hasPermission('backups.manage'))
                ? ['label' => 'System Utilities', 'soon' => true]
                : null,
        ])) : [];

        $adminNav = $user ? array_values(array_filter([
    $user->hasPermission('users.manage')
        ? ['label' => 'Users', 'href' => route('users.index'), 'active' => request()->routeIs('users.*')]
        : null,
    $user->hasPermission('roles.manage')
        ? ['label' => 'Roles & Permissions', 'href' => route('roles.index'), 'active' => request()->routeIs('roles.*')]
        : null,
    ($user->hasPermission('settings.manage') || $user->hasPermission('audit_logs.view') || $user->hasPermission('backups.manage'))
        ? ['label' => 'System Utilities', 'soon' => true]
        : null,
])) : [];

    @endphp

    <div class="min-h-screen flex">
        <aside class="w-64 shrink-0 bg-white border-r border-slate-200 flex flex-col">
            <div class="p-5 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-sm">
                        AA
                    </div>
                    <div>
                        <p class="font-semibold text-sm text-slate-900 leading-tight">AALMS Portal</p>
                        <p class="text-xs text-slate-500">Library Management</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 p-4 space-y-5 text-sm overflow-y-auto">
                @include('layouts.sidebar-group', ['title' => 'Core Modules', 'items' => $coreNav])
                @include('layouts.sidebar-group', ['title' => 'File Maintenance', 'items' => $maintenanceNav])
                @include('layouts.sidebar-group', ['title' => 'Administration', 'items' => $adminNav])
            </nav>

            @if($user)
                <div class="p-4 border-t border-slate-100 space-y-2">
                    <div class="px-2">
                        <p class="text-sm font-medium text-slate-900 truncate">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $user->role?->name }} &middot; {{ $user->username }}</p>
                    </div>

                    <a href="{{ route('password.change') }}"
                       class="block w-full text-left px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:bg-slate-100">
                        Change Password
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full text-left px-3 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <main class="flex-1 min-w-0 p-6 lg:p-8">
            @foreach(['status' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'error' => 'border-rose-200 bg-rose-50 text-rose-700'] as $key => $classes)
                @if(session($key))
                    <div class="mb-5 rounded-lg border px-4 py-3 text-sm {{ $classes }}">
                        {{ session($key) }}
                    </div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</body>
</html>