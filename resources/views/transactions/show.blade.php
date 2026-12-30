@extends('layouts.app')

@section('title', 'Transaction ' . $loan->transaction_code)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">{{ $loan->transaction_code }}</h1>
                <p class="text-sm text-slate-500">
                    Borrower: <span class="font-medium text-slate-800">{{ $loan->borrower?->full_name }}</span>
                    &middot; Borrowed {{ $loan->borrowed_at?->format('M d, Y h:i A') }}
                </p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Back to Transactions
            </a>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Accession</th>
                        <th class="px-4 py-3">Book</th>
                        <th class="px-4 py-3">Due Date</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Return / Renew</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($loan->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $item->bookCopy?->accession_number }}</td>
                            <td class="px-4 py-3 text-slate-900">{{ $item->bookCopy?->book?->title }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $item->due_date?->format('M d, Y') }}
                                @if($item->is_overdue)
                                    <span class="ml-1 text-xs font-medium text-rose-600">({{ $item->days_overdue }}d overdue)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 capitalize text-slate-700">
                                {{ $item->status }}
                                @if($item->returned_at)
                                    <span class="block text-xs text-slate-400">{{ $item->returned_at->format('M d, Y') }} ({{ $item->return_condition }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($item->returned_at === null && $item->status === 'borrowed')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('transactions.items.return', $item) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <select name="return_condition" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                                @foreach($returnConditions as $val => $label)
                                                    <option value="{{ $val }}">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700">
                                                Return
                                            </button>
                                        </form>

                                        @unless($item->is_overdue)
                                            <form method="POST" action="{{ route('transactions.items.renew', $item) }}">
                                                @csrf
                                                <button type="submit" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                                    Renew ({{ $item->renewal_count }})
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Completed</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @php $allFines = $loan->items->flatMap->fines; @endphp
        @if($allFines->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Assessed Fines</h2>
                @foreach($allFines as $fine)
                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-3 text-sm">
                        <div>
                            <p class="font-medium text-slate-900 capitalize">
                                {{ $fine->reason }} — {{ number_format((float) $fine->amount, 2) }}
                                <span class="ml-2 text-xs text-slate-500">({{ $fine->status }}, balance {{ number_format($fine->balance, 2) }})</span>
                            </p>
                            <p class="text-xs text-slate-500">{{ $fine->remarks }}</p>
                        </div>

                        @if(in_array($fine->status, ['unpaid', 'partial']))
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('transactions.fines.pay', $fine) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="number" step="0.01" min="0.01" name="amount_paid" value="{{ $fine->balance }}"
                                           class="w-24 rounded border border-slate-300 px-2 py-1 text-xs">
                                    <select name="payment_method" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        @foreach($paymentMethods as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="receipt_number" placeholder="OR #" class="w-24 rounded border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-indigo-700">
                                        Pay
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('transactions.fines.waive', $fine) }}">
                                    @csrf
                                    <button type="submit" class="rounded border border-rose-300 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                        Waive
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection