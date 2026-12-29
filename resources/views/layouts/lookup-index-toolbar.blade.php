<div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" action="{{ $action }}" class="flex gap-2 flex-1 max-w-md">
        @if($archived)
            <input type="hidden" name="archived" value="1">
        @endif
        <input type="text" name="q" value="{{ $search }}" placeholder="{{ $placeholder ?? 'Search...' }}"
               class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
        <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
            Filter
        </button>
        @if($search !== '')
            <a href="{{ route($routeName, $archived ? ['archived' => 1] : []) }}"
               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center">
                Clear
            </a>
        @endif
    </form>

    <span class="text-xs text-slate-500">{{ $total }} {{ $archived ? 'archived' : 'active' }}</span>
</div>