@extends('layouts.app')

@section('title', 'New Borrow Transaction')

@section('content')
    <div class="max-w-4xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">New Borrow Transaction</h1>
                <p class="text-sm text-slate-500">Select an eligible borrower and one or more available accession copies.</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Back to Transactions
            </a>
        </div>

        @if($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('transactions.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-6">
            @csrf

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="borrower_id" class="block text-sm font-medium text-slate-700">Borrower</label>
                    <select id="borrower_id" name="borrower_id" required
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <option value="">-- Choose active borrower --</option>
                        @foreach($borrowers as $borrower)
                            <option value="{{ $borrower->id }}" @selected(old('borrower_id') == $borrower->id)>
                                {{ $borrower->borrower_number }} — {{ $borrower->full_name }}
                                ({{ $borrower->borrowerType?->name ?? 'Borrower' }}, {{ $borrower->active_loans_count }} active)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="due_date" class="block text-sm font-medium text-slate-700">
                        Due Date Override <span class="text-xs font-normal text-slate-400">(defaults to borrower type / {{ $defaultDays }} days)</span>
                    </label>
                    <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}" min="{{ today()->toDateString() }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Available Book Copies</label>
                <div class="max-h-72 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-100">
                    @forelse($availableCopies as $copy)
                        <label class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="book_copy_ids[]" value="{{ $copy->id }}"
                                   @checked(in_array($copy->id, old('book_copy_ids', [])))
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="font-mono text-xs font-medium text-slate-800">{{ $copy->accession_number }}</span>
                            <span class="text-slate-900">{{ $copy->book?->title ?? 'Untitled' }}</span>
                            @if($copy->shelf_location)
                                <span class="ml-auto text-xs text-slate-400">Shelf: {{ $copy->shelf_location }}</span>
                            @endif
                        </label>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-slate-500">No available book copies to borrow.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700">Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="2"
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('transactions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Confirm Borrowing
                </button>
            </div>
        </form>
    </div>
@endsection