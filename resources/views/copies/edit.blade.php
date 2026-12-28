@extends('layouts.app')

@section('title', 'Edit Accession Copy')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('books.show', $copy->book_id) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
            &larr; Back to {{ $copy->book?->title ?? 'Book Details' }}
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">
            Edit Copy: <span class="font-mono">{{ $copy->accession_number }}</span>
        </h1>

        @if($isBorrowed)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This copy is currently checked out to
                <strong>{{ $copy->activeLoanItem?->loan?->borrower?->full_name ?? 'a borrower' }}</strong>.
                Its status is locked to <strong>Borrowed</strong> until returned through Transactions.
            </div>
        @endif

        @if($errors->any())
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="mt-5 rounded-xl bg-white border border-slate-200 p-6">
            <form method="POST" action="{{ route('copies.update', $copy) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="accession_number" class="block text-sm font-medium text-slate-700 mb-1">Accession Number *</label>
                    <input id="accession_number" name="accession_number" type="text" required
                           value="{{ old('accession_number', $copy->accession_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="barcode" class="block text-sm font-medium text-slate-700 mb-1">Barcode</label>
                    <input id="barcode" name="barcode" type="text"
                           value="{{ old('barcode', $copy->barcode) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="shelf_location" class="block text-sm font-medium text-slate-700 mb-1">Shelf Location</label>
                    <input id="shelf_location" name="shelf_location" type="text"
                           value="{{ old('shelf_location', $copy->shelf_location) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="acquisition_date" class="block text-sm font-medium text-slate-700 mb-1">Acquisition Date</label>
                    <input id="acquisition_date" name="acquisition_date" type="date"
                           value="{{ old('acquisition_date', $copy->acquisition_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="source" class="block text-sm font-medium text-slate-700 mb-1">Source</label>
                    <select id="source" name="source"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">Unspecified</option>
                        @foreach($sources as $value => $label)
                            <option value="{{ $value }}" @selected(old('source', $copy->source) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="cost" class="block text-sm font-medium text-slate-700 mb-1">Cost (PHP)</label>
                    <input id="cost" name="cost" type="number" step="0.01" min="0"
                           value="{{ old('cost', $copy->cost) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="condition" class="block text-sm font-medium text-slate-700 mb-1">Condition *</label>
                    <select id="condition" name="condition" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @foreach($conditions as $value => $label)
                            <option value="{{ $value }}" @selected(old('condition', $copy->condition) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                    @if($isBorrowed)
                        <input type="text" value="Borrowed (locked)" disabled
                               class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2 text-sm text-slate-500">
                    @else
                        <select id="status" name="status" required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            @foreach($editableStatuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $copy->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="sm:col-span-2">
                    <label for="status_remarks" class="block text-sm font-medium text-slate-700 mb-1">Status / Damage Remarks</label>
                    <textarea id="status_remarks" name="status_remarks" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">{{ old('status_remarks', $copy->status_remarks) }}</textarea>
                </div>

                <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                    @include('layouts.btn', [
                        'label' => 'Save Changes',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'class' => 'px-5',
                    ])
                    @include('layouts.btn', [
                        'label' => 'Cancel',
                        'href' => route('books.show', $copy->book_id),
                        'variant' => 'secondary',
                    ])
                </div>
            </form>
        </div>
    </div>
@endsection