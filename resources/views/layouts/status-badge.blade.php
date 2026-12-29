@php
    $status = strtolower((string) ($status ?? ''));
    $badge = match ($status) {
        'available', 'active', 'returned', 'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'borrowed', 'pending', 'soon'             => 'bg-amber-50 text-amber-700 border-amber-200',
        'overdue', 'lost', 'damaged', 'inactive'  => 'bg-rose-50 text-rose-700 border-rose-200',
        'archived', 'deleted'                     => 'bg-slate-100 text-slate-600 border-slate-200',
        default                                   => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    };
@endphp

<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badge }}">
    {{ $label ?? ucfirst($status ?: 'Unknown') }}
</span>