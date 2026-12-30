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

        if ($user) {
            $user->loadMissing('role');
        }

        $navItem = function (string $label, string $routeName, string $pattern, array $permissions, bool $requireAll = false) use ($user): ?array {
            if (! $user) {
                return null;
            }

            $allowed = $requireAll
                ? collect($permissions)->every(fn (string $p) => $user->hasPermission($p))
                : collect($permissions)->some(fn (string $p) => $user->hasPermission($p));

            if (! $allowed) {
                return null;
            }

            return [
                'label' => $label,
                'href' => route($routeName),
                'active' => request()->routeIs($pattern),
            ];
        };

        $coreNav = $user ? array_values(array_filter([
            ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            $navItem('Transactions', 'transactions.index', 'transactions.*', ['loans.view']),
            $navItem('Reports', 'reports.index', 'reports.*', ['reports.view']),
        ])) : [];

        $maintenanceNav = $user ? array_values(array_filter([
            $navItem('Books & Copies', 'books.index', 'books.*', ['books.view']),
            $navItem('Accession Inquiry', 'copies.index', 'copies.*', ['books.view']),
            $navItem('Categories', 'categories.index', 'categories.*', ['lookups.manage']),
            $navItem('Authors', 'authors.index', 'authors.*', ['lookups.manage']),
            $navItem('Publishers', 'publishers.index', 'publishers.*', ['lookups.manage']),
            $navItem('Borrowers', 'borrowers.index', 'borrowers.*', ['borrowers.view']),
            $navItem('Suppliers', 'suppliers.index', 'suppliers.*', ['lookups.manage']),
            $navItem('Acquisitions', 'acquisitions.index', 'acquisitions.*', ['books.manage']),
        ])) : [];

        $adminNav = $user ? array_values(array_filter([
            $navItem('Users', 'users.index', 'users.*', ['users.manage']),
            $navItem('Roles & Permissions', 'roles.index', 'roles.*', ['roles.manage']),
            $navItem('System Utilities', 'system-utilities.index', 'system-utilities.*', [
                'settings.manage',
                'audit_logs.view',
                'backups.manage',
            ]),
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