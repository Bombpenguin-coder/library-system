@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6 print:hidden">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Reports</h1>
            <p class="text-sm text-slate-500">Generate, filter, export CSV, or print library reports.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Export CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                Print Report
            </button>
        </div>
    </div>

    <!-- Report Type Selector -->
    <div class="flex flex-wrap gap-2 mb-5 print:hidden">
        @foreach ($reports as $key => $label)
            <a href="{{ route('reports.index', ['type' => $key, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-medium border transition {{ $activeType === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Date Filter -->
    <form method="GET" action="{{ route('reports.index') }}"
          class="rounded-xl bg-white border border-slate-200 p-4 mb-6 flex flex-wrap items-end gap-3 print:hidden">
        <input type="hidden" name="type" value="{{ $activeType }}">

        <div>
            <label for="date_from" class="block text-xs font-medium text-slate-600 mb-1">From</label>
            <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="date_to" class="block text-xs font-medium text-slate-600 mb-1">To</label>
            <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>

        <button type="submit"
                class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800 cursor-pointer">
            Apply Filter
        </button>

        <a href="{{ route('reports.index', ['type' => $activeType]) }}"
           class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
            Reset
        </a>
    </form>

    <!-- Printable Header -->
    <div class="rounded-xl bg-white border border-slate-200 p-6 space-y-5 print:border-0 print:p-0">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 border-b border-slate-200 pb-4">
            <div>
                <p class="text-xs uppercase tracking-wider text-slate-500">{{ $schoolName }}</p>
                @if ($schoolAddress)
                    <p class="text-xs text-slate-500">{{ $schoolAddress }}</p>
                @endif
                <h2 class="text-lg font-semibold text-slate-900 mt-1">{{ $activeLabel }}</h2>
            </div>
            <div class="text-xs text-slate-500 sm:text-right">
                @if ($schoolYear)
                    <p>SY: {{ $schoolYear }}</p>
                @endif
                <p>Generated: {{ now()->format('M d, Y h:i A') }}</p>
            </div>
        </div>

        @if ($moduleNotice)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ $moduleNotice }}
            </div>
        @endif

        <!-- Summary Chips -->
        <div class="flex flex-wrap gap-3">
            @foreach ($summary as $metric => $val)
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2">
                    <span class="text-xs text-slate-500">{{ $metric }}:</span>
                    <span class="text-sm font-semibold text-slate-900 ml-1">{{ $val }}</span>
                </div>
            @endforeach
        </div>

        <!-- Report Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        @foreach ($headers as $col)
                            <th class="px-4 py-3 font-semibold">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="px-4 py-2.5 text-slate-700 whitespace-nowrap">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headers) }}" class="px-4 py-8 text-center text-sm text-slate-500">
                                No records found for this report.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection