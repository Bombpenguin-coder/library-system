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
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Core Modules
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Dashboard</span>
                        </a>

                        @if($user->hasPermission('loans.view'))
                            <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-400 cursor-default">
                                <span>Transactions</span>
                                <span class="text-[10px] uppercase tracking-wide">Soon</span>
                            </span>
                        @endif

                        @if($user->hasPermission('reports.view'))
                            <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-400 cursor-default">
                                <span>Printable Reports</span>
                                <span class="text-[10px] uppercase tracking-wide">Soon</span>
                            </span>
                        @endif
                    </div>
                </div>

                @if($user->hasPermission('lookups.manage') || $user->hasPermission('books.view') || $user->hasPermission('borrowers.view'))
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            File Maintenance
                        </p>
                        <div class="space-y-1">
                            @if($user->hasPermission('books.view'))
                                <a href="{{ route('books.index') }}"
                                class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('books.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span>Books &amp; Copies</span>
                                </a>
                                <a href="{{ route('copies.index') }}"
                                class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('copies.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span>Accession Inquiry</span>
                                </a>
                            @endif

                            @if($user->hasPermission('lookups.manage'))
                                <a href="{{ route('categories.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('categories.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span>Categories</span>
                                </a>
                                <a href="{{ route('authors.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('authors.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span>Authors</span>
                                </a>
                                <a href="{{ route('publishers.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-lg font-medium {{ request()->routeIs('publishers.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span>Publishers</span>
                                </a>
                            @endif

                            @if($user->hasPermission('borrowers.view'))
                                <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-400 cursor-default">
                                    <span>Borrowers</span>
                                    <span class="text-[10px] uppercase tracking-wide">Soon</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endif

                @if($user->hasPermission('settings.manage') || $user->hasPermission('users.manage') || $user->hasPermission('audit_logs.view'))
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            Administration
                        </p>
                        <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-400 cursor-default">
                            <span>System Utilities</span>
                            <span class="text-[10px] uppercase tracking-wide">Soon</span>
                        </span>
                    </div>
                @endif
            </nav>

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
        </aside>

        <main class="flex-1 min-w-0 p-6 lg:p-8">
            @if(session('status'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>