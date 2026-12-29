@extends('layouts.app')

@section('title', 'Accession Inquiry')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Accession Inquiry</h1>
            <p class="text-sm text-slate-500">Look up individual physical copies by accession number, barcode, shelf, or title.</p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
            <a href="{{ route('copies.index') }}"
               class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Active
            </a>
            <a href="{{ route('copies.index', ['archived' => 1]) }}"
               class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Archived
            </a>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ route('copies.index') }}" class="flex flex-col sm:flex-row gap-2 flex-1">
                @if($archived)
                    <input type="hidden" name="archived" value="1">
                @endif

                <input type="text" name="q" value="{{ $search }}" autofocus
                       placeholder="Scan barcode or search accession no., shelf, title, or author..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                <select name="status"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Statuses</option>
                    @foreach($allStatuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
                    Search
                </button>

                @if($search !== '' || $status !== '')
                    <a href="{{ route('copies.index', $archived ? ['archived' => 1] : []) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                        Clear
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500 whitespace-nowrap">{{ $copies->total() }} {{ $archived ? 'archived' : 'active' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Accession No. / Barcode</th>
                        <th class="px-5 py-3 font-medium">Book Title</th>
                        <th class="px-5 py-3 font-medium">Shelf</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Current / Last Borrower</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($copies as $copy)
                        @php
                            $statusKey = $copy->status === 'for_repair' ? 'damaged' : $copy->status;
                            $statusLabel = str_replace('_', ' ', ucfirst($copy->status));
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">
                                <div class="font-semibold text-slate-900">{{ $copy->accession_number }}</div>
                                @if($copy->barcode)
                                    <div class="text-slate-400">{{ $copy->barcode }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($copy->book && ! $copy->book->trashed())
                                    <a href="{{ route('books.show', $copy->book) }}" class="font-medium text-indigo-700 hover:underline">
                                        {{ $copy->book->title }}
                                    </a>
                                @else
                                    <span class="font-medium text-slate-700">{{ $copy->book?->title ?? 'Archived Book' }}</span>
                                @endif
                                @if($copy->book?->call_number)
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $copy->book->call_number }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $copy->shelf_location ?: '—' }}</td>
                            <td class="px-5 py-3">
                                @include('layouts.status-badge', [
                                    'status' => $statusKey,
                                    'label' => $statusLabel,
                                ])
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                @if($copy->activeLoanItem)
                                    <span class="font-medium text-indigo-700">Out:</span>
                                    {{ $copy->activeLoanItem->loan?->borrower?->full_name ?? 'Archived Borrower' }}
                                @elseif($copy->lastLoanItem)
                                    <span class="text-slate-400">Last:</span>
                                    {{ $copy->lastLoanItem->loan?->borrower?->full_name ?? 'Archived Borrower' }}
                                @else
                                    <span class="text-slate-400">Never borrowed</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if(auth()->user()->hasPermission('copies.manage'))
                                    @if($archived)
                                        <form method="POST" action="{{ route('copies.restore', $copy->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            @include('layouts.tooltip', [
                                                'text' => 'Restore copy to catalog',
                                                'slot' => new \Illuminate\Support\HtmlString(
                                                    '<button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">Restore</button>'
                                                ),
                                            ])
                                        </form>
                                    @else
                                        @include('layouts.tooltip', [
                                            'text' => 'Edit copy details & status',
                                            'slot' => new \Illuminate\Support\HtmlString(
                                                '<a href="' . e(route('copies.edit', $copy)) . '" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Edit</a>'
                                            ),
                                        ])
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} copies matched your query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($copies->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $copies->links() }}
            </div>
        @endif
    </div>
@endsection