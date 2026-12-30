@extends('layouts.app')

@section('title', 'Transactions')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Transactions</h1>
                <p class="text-sm text-slate-500">Manage borrowing, returns, renewals, overdue items, and fines.</p>
            </div>
            <a href="{{ route('transactions.create') }}"
               class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + New Borrow
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-slate-500">Active Borrowed</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $summary['active_items'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-slate-500">Overdue Items</p>
                <p class="mt-1 text-2xl font-semibold text-rose-600">{{ $summary['overdue_items'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-slate-500">Returned Today</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-600">{{ $summary['returned_today'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase text-slate-500">Open Fines</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format((float) $summary['unpaid_fines'], 2) }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach(['active' => 'Active Loans', 'overdue' => 'Overdue', 'returned' => 'Returned', 'fines' => 'Unpaid Fines'] as $key => $label)
                    <a href="{{ route('transactions.index', ['tab' => $key, 'q' => $search]) }}"
                       class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab === $key ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('transactions.index') }}" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Search txn code, borrower, accession..."
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none">
                <button type="submit"
                        class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-slate-800">
                    Search
                </button>
            </form>
        </div>

        @if($tab === 'fines')
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book / Accession</th>
                            <th class="px-4 py-3">Reason</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Balance</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($fines as $fine)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $fine->borrower?->full_name ?? 'Unknown' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $fine->loanItem?->bookCopy?->book?->title ?? '—' }}
                                    <span class="text-xs text-slate-400">({{ $fine->loanItem?->bookCopy?->accession_number ?? '—' }})</span>
                                </td>
                                <td class="px-4 py-3 capitalize text-slate-600">{{ $fine->reason }}</td>
                                <td class="px-4 py-3 text-right text-slate-900">{{ number_format((float) $fine->amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-medium text-rose-600">{{ number_format($fine->balance, 2) }}</td>
                                <td class="px-4 py-3 capitalize text-slate-600">{{ $fine->status }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if($fine->loan_id ?? $fine->loanItem?->loan_id)
                                        <a href="{{ route('transactions.show', $fine->loanItem->loan_id) }}"
                                           class="text-indigo-600 hover:underline">Settle</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">No unpaid fines found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $fines->links() }}</div>
        @else
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Transaction</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Items</th>
                            <th class="px-4 py-3">Borrowed</th>
                            <th class="px-4 py-3">Processed By</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($loans as $loan)
                            @php $hasOverdue = $loan->items->contains(fn ($i) => $i->is_overdue); @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $loan->transaction_code }}
                                    @if($hasOverdue)
                                        <span class="ml-1.5 rounded bg-rose-100 px-1.5 py-0.5 text-xs font-medium text-rose-700">Overdue</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $loan->borrower?->full_name ?? 'Unknown' }}
                                    <span class="text-xs text-slate-400">({{ $loan->borrower?->borrower_number }})</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $loan->items->whereNull('returned_at')->count() }} active / {{ $loan->items->count() }} total
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $loan->borrowed_at?->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $loan->processedBy?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('transactions.show', $loan) }}"
                                       class="font-medium text-indigo-600 hover:underline">Manage</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">No transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $loans->links() }}</div>
        @endif
    </div>
@endsection