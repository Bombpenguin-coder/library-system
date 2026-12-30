@extends('layouts.app')

@section('title', 'System Utilities')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">System Utilities</h1>
            <p class="text-sm text-slate-500">Manage library configuration settings and review system audit logs.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="flex items-center gap-2 border-b border-slate-200 mb-6">
        @if ($canManageSettings)
            <a href="{{ route('system-utilities.index', ['tab' => 'settings']) }}"
               class="px-4 py-2.5 text-sm font-medium border-b-2 transition -mb-px {{ $activeTab === 'settings' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                Settings
            </a>
        @endif
        @if ($canViewAuditLogs)
            <a href="{{ route('system-utilities.index', ['tab' => 'audit-logs']) }}"
               class="px-4 py-2.5 text-sm font-medium border-b-2 transition -mb-px {{ $activeTab === 'audit-logs' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                Audit Logs
            </a>
        @endif
    </div>

    @if ($activeTab === 'settings' && $canManageSettings)
        <form method="POST" action="{{ route('system-utilities.settings.update') }}" class="space-y-6 max-w-4xl">
            @csrf
            @method('PUT')

            <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-100 pb-3">General &amp; School Info</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="school_name" class="block text-sm font-medium text-slate-700 mb-1">School Name</label>
                        <input id="school_name" name="school_name" type="text"
                               value="{{ old('school_name', \App\Models\Setting::getValue('school_name')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="school_address" class="block text-sm font-medium text-slate-700 mb-1">School Address</label>
                        <input id="school_address" name="school_address" type="text"
                               value="{{ old('school_address', \App\Models\Setting::getValue('school_address')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="school_year" class="block text-sm font-medium text-slate-700 mb-1">Active School Year</label>
                        <input id="school_year" name="school_year" type="text"
                               value="{{ old('school_year', \App\Models\Setting::getValue('school_year')) }}"
                               placeholder="2026-2027"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="retention_years" class="block text-sm font-medium text-slate-700 mb-1">Record Retention (Years)</label>
                        <input id="retention_years" name="retention_years" type="number" min="0" max="100"
                               value="{{ old('retention_years', \App\Models\Setting::getValue('retention_years')) }}"
                               placeholder="Leave blank if pending"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="library_open_time" class="block text-sm font-medium text-slate-700 mb-1">Library Open Time (24h)</label>
                        <input id="library_open_time" name="library_open_time" type="time"
                               value="{{ old('library_open_time', \App\Models\Setting::getValue('library_open_time', '07:00')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="library_close_time" class="block text-sm font-medium text-slate-700 mb-1">Library Close Time (24h)</label>
                        <input id="library_close_time" name="library_close_time" type="time"
                               value="{{ old('library_close_time', \App\Models\Setting::getValue('library_close_time', '18:00')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>
                </div>
            </section>

            <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-100 pb-3">Fines &amp; Penalties</h2>
                <div class="grid gap-4 sm:grid-cols-2 items-center">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="fines_enabled" value="1"
                               @checked(\App\Models\Setting::getBool('fines_enabled'))
                               class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Enable Overdue Fines</span>
                            <span class="block text-xs text-slate-500">Disable per current school policy if fines are waived.</span>
                        </span>
                    </label>

                    <div>
                        <label for="grace_period_days" class="block text-sm font-medium text-slate-700 mb-1">Grace Period (Days)</label>
                        <input id="grace_period_days" name="grace_period_days" type="number" min="0" max="365"
                               value="{{ old('grace_period_days', \App\Models\Setting::getValue('grace_period_days', 0)) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>
                </div>
            </section>

            <section class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-100 pb-3">Notifications</h2>
                <div class="grid gap-4 sm:grid-cols-2 items-start">
                    <div class="space-y-3">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="email_enabled" value="1"
                                   @checked(\App\Models\Setting::getBool('email_enabled'))
                                   class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Enable Email Notifications</span>
                                <span class="block text-xs text-slate-500">Send automated SMTP reminders.</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="sms_enabled" value="1"
                                   @checked(\App\Models\Setting::getBool('sms_enabled'))
                                   class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Enable SMS Notifications</span>
                                <span class="block text-xs text-slate-500">Send reminders via SMS gateway.</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label for="due_reminder_days_before" class="block text-sm font-medium text-slate-700 mb-1">Due Reminder (Days Before)</label>
                        <input id="due_reminder_days_before" name="due_reminder_days_before" type="number" min="0" max="30"
                               value="{{ old('due_reminder_days_before', \App\Models\Setting::getValue('due_reminder_days_before', 1)) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                @include('layouts.btn', [
                    'label' => 'Save Settings',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'class' => 'px-5 py-2.5 text-sm',
                ])
            </div>
        </form>
    @endif

    @if ($activeTab === 'audit-logs' && $canViewAuditLogs)
        <div class="space-y-4">
            <form method="GET" action="{{ route('system-utilities.index') }}"
                  class="rounded-xl bg-white border border-slate-200 p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <input type="hidden" name="tab" value="audit-logs">

                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search action, entity, IP, user..."
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none lg:col-span-2">

                <select name="user_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">All Users</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>

                <select name="action" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">All Actions</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
                    @endforeach
                </select>

                <select name="entity_type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">All Entities</option>
                    @foreach ($entityTypes as $ent)
                        <option value="{{ $ent }}" @selected(request('entity_type') === $ent)>{{ $ent }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    @include('layouts.btn', [
                        'label' => 'Filter',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'class' => 'text-xs px-4 py-2 flex-1',
                    ])
                    @include('layouts.btn', [
                        'label' => 'Reset',
                        'href' => route('system-utilities.index', ['tab' => 'audit-logs']),
                        'variant' => 'secondary',
                        'class' => 'text-xs px-3 py-2',
                    ])
                </div>
            </form>

            <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Timestamp</th>
                                <th class="px-4 py-3 font-semibold">User</th>
                                <th class="px-4 py-3 font-semibold">Action</th>
                                <th class="px-4 py-3 font-semibold">Entity</th>
                                <th class="px-4 py-3 font-semibold">IP Address</th>
                                <th class="px-4 py-3 font-semibold">Changes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($logs as $log)
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                        {{ $log->created_at?->format('M d, Y h:i A') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-900">
                                        {{ $log->user?->name ?? 'System' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                        {{ $log->entity_type ?? '—' }}
                                        @if ($log->entity_id)
                                            <span class="text-slate-400">#{{ $log->entity_id }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-500">
                                        {{ $log->ip_address ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        @if ($log->old_values || $log->new_values)
                                            <details class="cursor-pointer">
                                                <summary class="text-indigo-600 hover:text-indigo-800 font-medium">View diff</summary>
                                                <div class="mt-2 space-y-1.5 max-w-md">
                                                    @if ($log->old_values)
                                                        <pre class="rounded bg-rose-50 p-2 text-[11px] text-rose-800 overflow-x-auto">Old: {{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}</pre>
                                                    @endif
                                                    @if ($log->new_values)
                                                        <pre class="rounded bg-emerald-50 p-2 text-[11px] text-emerald-800 overflow-x-auto">New: {{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
                                                    @endif
                                                </div>
                                            </details>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                        No audit log entries found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection