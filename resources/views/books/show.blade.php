@extends('layouts.app')

@section('title', $book->title)

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <a href="{{ route('books.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Books</a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $book->title }}</h1>
            @if($book->subtitle)
                <p class="text-sm text-slate-500">{{ $book->subtitle }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $book->available_copies_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                {{ $book->available_copies_count }} / {{ $book->copies_count }} Available
            </span>

            @if(auth()->user()->hasPermission('books.manage'))
                <a href="{{ route('books.edit', $book) }}"
                   class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-1.5 text-xs font-medium text-slate-700">
                    Edit Title
                </a>
                <form method="POST" action="{{ route('books.destroy', $book) }}"
                      onsubmit="return confirm('Archive this book title?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-white hover:bg-rose-50 px-3.5 py-1.5 text-xs font-medium text-rose-600 cursor-pointer">
                        Archive
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 p-6 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Authors</p>
            <p class="mt-1 text-slate-800">{{ $book->authors->pluck('full_name')->implode(', ') ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Category</p>
            <p class="mt-1 text-slate-800">
                {{ $book->category?->name ?? '—' }}
                @if($book->category?->lc_class_prefix)
                    <span class="font-mono text-xs text-slate-500">({{ $book->category->lc_class_prefix }})</span>
                @endif
            </p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">LC Call Number</p>
            <p class="mt-1 font-mono text-xs text-slate-800">{{ $book->call_number ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">ISBN</p>
            <p class="mt-1 font-mono text-xs text-slate-800">{{ $book->isbn ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Publisher</p>
            <p class="mt-1 text-slate-800">{{ $book->publisher?->name ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Material Type</p>
            <p class="mt-1 text-slate-800">{{ $materialTypes[$book->material_type] ?? ucfirst($book->material_type) }}</p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Copyright / Pub. Year</p>
            <p class="mt-1 text-slate-800">
                {{ $book->copyright_year ?: '—' }} / {{ $book->publication_year ?: '—' }}
            </p>
        </div>
        <div>
            <p class="text-xs uppercase text-slate-400 font-medium">Edition</p>
            <p class="mt-1 text-slate-800">{{ $book->edition ?: '—' }}</p>
        </div>

        @if($book->subject_keywords)
            <div class="sm:col-span-2 lg:col-span-4">
                <p class="text-xs uppercase text-slate-400 font-medium">Subject Keywords</p>
                <p class="mt-1 text-slate-700">{{ $book->subject_keywords }}</p>
            </div>
        @endif

        @if($book->description)
            <div class="sm:col-span-2 lg:col-span-4">
                <p class="text-xs uppercase text-slate-400 font-medium">Notes / Summary</p>
                <p class="mt-1 text-slate-700 whitespace-pre-line">{{ $book->description }}</p>
            </div>
        @endif
    </div>

    @if(auth()->user()->hasPermission('copies.manage') && ! $archivedCopies)
        <div class="rounded-xl bg-white border border-slate-200 p-5 mb-6">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Add Accession Copy</h2>

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('books.copies.store', $book) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @csrf

                <div>
                    <label for="accession_number" class="block text-xs font-medium text-slate-600 mb-1">Accession Number *</label>
                    <input id="accession_number" name="accession_number" type="text" value="{{ old('accession_number') }}" required
                           placeholder="e.g., ACC-2026-0002"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="barcode" class="block text-xs font-medium text-slate-600 mb-1">Barcode</label>
                    <input id="barcode" name="barcode" type="text" value="{{ old('barcode') }}" placeholder="Optional"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="shelf_location" class="block text-xs font-medium text-slate-600 mb-1">Shelf Location</label>
                    <input id="shelf_location" name="shelf_location" type="text" value="{{ old('shelf_location') }}" placeholder="e.g., Shelf A-02"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="acquisition_date" class="block text-xs font-medium text-slate-600 mb-1">Acquisition Date</label>
                    <input id="acquisition_date" name="acquisition_date" type="date" value="{{ old('acquisition_date') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="source" class="block text-xs font-medium text-slate-600 mb-1">Source</label>
                    <select id="source" name="source"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">Unspecified</option>
                        @foreach($sources as $value => $label)
                            <option value="{{ $value }}" @selected(old('source') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="cost" class="block text-xs font-medium text-slate-600 mb-1">Cost (PHP)</label>
                    <input id="cost" name="cost" type="number" step="0.01" min="0" value="{{ old('cost') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="condition" class="block text-xs font-medium text-slate-600 mb-1">Condition *</label>
                    <select id="condition" name="condition" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @foreach($conditions as $value => $label)
                            <option value="{{ $value }}" @selected(old('condition', 'good') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-medium text-slate-600 mb-1">Status *</label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @foreach($editableStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', 'available') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="status_remarks" class="block text-xs font-medium text-slate-600 mb-1">Remarks</label>
                    <input id="status_remarks" name="status_remarks" type="text" value="{{ old('status_remarks') }}"
                           placeholder="Optional condition or acquisition note"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="w-full rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 transition cursor-pointer">
                        Add Copy
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Physical Accession Copies</h2>
                <p class="text-xs text-slate-500">{{ $copies->count() }} {{ $archivedCopies ? 'archived' : 'active' }} copies listed</p>
            </div>

            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 text-xs font-medium">
                <a href="{{ route('books.show', $book) }}"
                   class="px-3 py-1 rounded-md {{ ! $archivedCopies ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    Active
                </a>
                <a href="{{ route('books.show', ['book' => $book, 'archived_copies' => 1]) }}"
                   class="px-3 py-1 rounded-md {{ $archivedCopies ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    Archived
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Accession No. / Barcode</th>
                        <th class="px-5 py-3 font-medium">Shelf</th>
                        <th class="px-5 py-3 font-medium">Condition</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Current / Last Borrower</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($copies as $copy)
                        @php
                            $badge = match($copy->status) {
                                'available' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'borrowed' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'for_repair', 'damaged' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'lost', 'retired' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">
                                <div class="font-semibold text-slate-900">{{ $copy->accession_number }}</div>
                                @if($copy->barcode)
                                    <div class="text-slate-400">{{ $copy->barcode }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $copy->shelf_location ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ ucfirst($copy->condition) }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badge }}">
                                    {{ str_replace('_', ' ', ucfirst($copy->status)) }}
                                </span>
                                @if($copy->status_remarks)
                                    <p class="mt-1 text-xs text-slate-500">{{ $copy->status_remarks }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                @if($copy->activeLoanItem)
                                    <span class="font-medium text-indigo-700">Out:</span>
                                    {{ $copy->activeLoanItem->loan?->borrower?->full_name ?? 'Archived Borrower' }}
                                    <span class="block text-slate-400">Due {{ $copy->activeLoanItem->due_date?->format('M j, Y') }}</span>
                                @elseif($copy->lastLoanItem)
                                    <span class="text-slate-400">Last:</span>
                                    {{ $copy->lastLoanItem->loan?->borrower?->full_name ?? 'Archived Borrower' }}
                                @else
                                    <span class="text-slate-400">Never borrowed</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if(auth()->user()->hasPermission('copies.manage'))
                                    @if($archivedCopies)
                                        <form method="POST" action="{{ route('copies.restore', $copy->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                                Restore
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('copies.edit', $copy) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                            Edit
                                        </a>
                                        @if($copy->status !== 'borrowed')
                                            <form method="POST" action="{{ route('copies.destroy', $copy) }}" class="inline"
                                                  onsubmit="return confirm('Archive copy {{ $copy->accession_number }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                                    Archive
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archivedCopies ? 'archived' : 'active' }} copies recorded for this title.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection