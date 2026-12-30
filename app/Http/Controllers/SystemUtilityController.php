<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemUtilityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageSettings = $user->hasPermission('settings.manage');
        $canViewAuditLogs = $user->hasPermission('audit_logs.view');

        // Default to settings tab if allowed, otherwise audit logs
        $activeTab = $request->query('tab', $canManageSettings ? 'settings' : 'audit-logs');
        if ($activeTab === 'settings' && ! $canManageSettings) {
            $activeTab = 'audit-logs';
        }
        if ($activeTab === 'audit-logs' && ! $canViewAuditLogs) {
            $activeTab = 'settings';
        }

        // Settings grouped by `group`
        $settingsByGroup = $canManageSettings
            ? Setting::orderBy('group')->orderBy('id')->get()->groupBy('group')
            : collect();

        // Audit Logs with filters
        $logs = null;
        $actions = collect();
        $entityTypes = collect();
        $users = collect();

        if ($canViewAuditLogs) {
            $query = AuditLog::with('user')->latest('created_at')->latest('id');

            if ($search = trim((string) $request->query('search'))) {
                $query->where(function ($q) use ($search) {
                    $q->where('action', 'like', "%{$search}%")
                        ->orWhere('entity_type', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            }

            if ($action = $request->query('action')) {
                $query->where('action', $action);
            }

            if ($entity = $request->query('entity_type')) {
                $query->where('entity_type', $entity);
            }

            if ($userId = $request->query('user_id')) {
                $query->where('user_id', $userId);
            }

            $logs = $query->paginate(20)->withQueryString();
            $actions = AuditLog::distinct()->orderBy('action')->pluck('action');
            $entityTypes = AuditLog::whereNotNull('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type');
            $users = User::orderBy('name')->get(['id', 'name']);
        }

       return view('system-utilities.index', compact(
    'activeTab',
    'canManageSettings',
    'canViewAuditLogs',
    'settingsByGroup',
    'logs',
    'actions',
    'entityTypes',
    'users'
));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $booleanKeys = ['fines_enabled', 'email_enabled', 'sms_enabled'];

        $validated = $request->validate([
            'school_name' => ['nullable', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'library_open_time' => ['nullable', 'string', 'max:20'],
            'library_close_time' => ['nullable', 'string', 'max:20'],
            'school_year' => ['nullable', 'string', 'max:50'],
            'retention_years' => ['nullable', 'integer', 'min:0', 'max:100'],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'due_reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
        ]);

        $oldValues = [];
        $newValues = [];

        foreach ($validated as $key => $value) {
            $oldValues[$key] = Setting::getValue($key);
            $group = match ($key) {
                'grace_period_days' => 'fines',
                'due_reminder_days_before' => 'notifications',
                default => 'general',
            };
            Setting::setValue($key, $value, $group);
            $newValues[$key] = $value === null ? null : (string) $value;
        }

        foreach ($booleanKeys as $key) {
            $oldValues[$key] = Setting::getValue($key);
            $boolVal = $request->boolean($key);
            $group = $key === 'fines_enabled' ? 'fines' : 'notifications';
            Setting::setValue($key, $boolVal, $group);
            $newValues[$key] = $boolVal ? 'true' : 'false';
        }

        AuditLog::record('settings.updated', 'settings', null, $oldValues, $newValues);

        return redirect()
            ->route('system-utilities.index', ['tab' => 'settings'])
            ->with('status', 'System settings updated successfully.');
    }
}