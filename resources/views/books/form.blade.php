@extends('layouts.app')

@php
    $isEdit = isset($book) && $book !== null;
    $selectedAuthors = array_map('intval', old('author_ids', $selectedAuthorIds ?? []));
    $yearMax = date('Y') + 1;
@endphp

@section('title', $isEdit ? 'Edit Book' : 'Add Book')

@section('content')
    <div class="max-w-4xl space-y-6">
        <div>
            <a href="{{ $isEdit ? route('books.show', $book) : route('books.index') }}"
               class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                &larr; {{ $isEdit ? 'Back to Book Details' : 'Back to Books' }}
            </a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">
                {{ $isEdit ? 'Edit Book' : 'Add New Book' }}
            </h1>
            @unless($isEdit)
                <p class="text-sm text-slate-500">Enter bibliographic details using Library of Congress (LC) cataloging fields.</p>
            @endunless
        </div>

        @if(! $isEdit && $categories->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                No categories exist yet.
                <a href="{{ route('categories.index') }}" class="font-semibold underline">Add a category first</a>
                before cataloging books.
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $isEdit ? route('books.update', $book) : route('books.store') }}"
              class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">Bibliographic Details</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Title *</label>
                        <input id="title" name="title" type="text" required
                               value="{{ old('title', $book->title ?? '') }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <label for="subtitle" class="block text-sm font-medium text-slate-700 mb-1">Subtitle</label>
                        <input id="subtitle" name="subtitle" type="text"
                               value="{{ old('subtitle', $book->subtitle ?? '') }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="category_id" class="block text-sm font-medium text-slate-700 mb-1">Category *</label>
                        <select id="category_id" name="category_id" required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            @unless($isEdit)
                                <option value="">Select category...</option>
                            @endunless
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id ?? '') === (string) $category->id)>
                                    {{ $category->name }} @if($category->lc_class_prefix) ({{ $category->lc_class_prefix }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="material_type" class="block text-sm font-medium text-slate-700 mb-1">Material Type *</label>
                        <select id="material_type" name="material_type" required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            @foreach($materialTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('material_type', $book->material_type ?? 'textbook') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="publisher_id" class="block text-sm font-medium text-slate-700 mb-1">Publisher</label>
                        <select id="publisher_id" name="publisher_id"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            <option value="">None / Unspecified</option>
                            @foreach($publishers as $publisher)
                                <option value="{{ $publisher->id }}" @selected((string) old('publisher_id', $book->publisher_id ?? '') === (string) $publisher->id)>
                                    {{ $publisher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="call_number" class="block text-sm font-medium text-slate-700 mb-1">LC Call Number</label>
                        <input id="call_number" name="call_number" type="text"
                               value="{{ old('call_number', $book->call_number ?? '') }}"
                               placeholder="e.g., QA76.9.A43 C66 2022"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="isbn" class="block text-sm font-medium text-slate-700 mb-1">ISBN</label>
                        <input id="isbn" name="isbn" type="text"
                               value="{{ old('isbn', $book->isbn ?? '') }}"
                               placeholder="e.g., 978-971-..."
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="edition" class="block text-sm font-medium text-slate-700 mb-1">Edition</label>
                        <input id="edition" name="edition" type="text"
                               value="{{ old('edition', $book->edition ?? '') }}"
                               placeholder="e.g., 3rd ed."
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="copyright_year" class="block text-sm font-medium text-slate-700 mb-1">Copyright Year</label>
                        <input id="copyright_year" name="copyright_year" type="number" min="1000" max="{{ $yearMax }}"
                               value="{{ old('copyright_year', $book->copyright_year ?? '') }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="publication_year" class="block text-sm font-medium text-slate-700 mb-1">Publication Year</label>
                        <input id="publication_year" name="publication_year" type="number" min="1000" max="{{ $yearMax }}"
                               value="{{ old('publication_year', $book->publication_year ?? '') }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-sm font-medium text-slate-700">Authors</label>
                            @unless($isEdit)
                                <a href="{{ route('authors.index') }}" class="text-xs text-indigo-600 hover:underline">Manage authors</a>
                            @endunless
                        </div>

                        @if($authors->isEmpty())
                            <p class="text-xs text-slate-500 py-2">
                                No authors added yet.@unless($isEdit) You can still save the book and add authors later.@endunless
                            </p>
                        @else
                            <input type="text" id="author-filter" placeholder="Type to filter authors..."
                                   class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                            <div id="author-list" class="max-h-44 overflow-y-auto rounded-lg border border-slate-200 p-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($authors as $author)
                                    <label class="author-option flex items-center gap-2 text-sm text-slate-700 cursor-pointer"
                                           data-name="{{ strtolower($author->full_name) }}">
                                        <input type="checkbox" name="author_ids[]" value="{{ $author->id }}"
                                               @checked(in_array($author->id, $selectedAuthors, true))
                                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $author->full_name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="md:col-span-2">
                        <label for="subject_keywords" class="block text-sm font-medium text-slate-700 mb-1">Subject Keywords / Topics</label>
                        <input id="subject_keywords" name="subject_keywords" type="text"
                               value="{{ old('subject_keywords', $book->subject_keywords ?? '') }}"
                               placeholder="e.g., algebra, quadratics, Filipino literature, world history"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @unless($isEdit)
                            <p class="mt-1 text-xs text-slate-400">Helps locate books when students only remember the topic.</p>
                        @endunless
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Notes / Summary</label>
                        <textarea id="description" name="description" rows="3"
                                  class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">{{ old('description', $book->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            @if(! $isEdit && auth()->user()->hasPermission('copies.manage'))
                <div class="rounded-xl bg-white border border-slate-200 p-6 space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Initial Accession Copy (Optional)</h2>
                        <p class="text-xs text-slate-500">Leave Accession Number blank if you want to add physical copies later.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="initial_accession_number" class="block text-sm font-medium text-slate-700 mb-1">Accession Number</label>
                            <input id="initial_accession_number" name="initial_accession_number" type="text"
                                   value="{{ old('initial_accession_number') }}" placeholder="e.g., ACC-2026-0001"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <div>
                            <label for="initial_barcode" class="block text-sm font-medium text-slate-700 mb-1">Barcode</label>
                            <input id="initial_barcode" name="initial_barcode" type="text"
                                   value="{{ old('initial_barcode') }}" placeholder="Optional"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <div>
                            <label for="initial_shelf_location" class="block text-sm font-medium text-slate-700 mb-1">Shelf Location</label>
                            <input id="initial_shelf_location" name="initial_shelf_location" type="text"
                                   value="{{ old('initial_shelf_location') }}" placeholder="e.g., Shelf A-02"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <div>
                            <label for="initial_acquisition_date" class="block text-sm font-medium text-slate-700 mb-1">Acquisition Date</label>
                            <input id="initial_acquisition_date" name="initial_acquisition_date" type="date"
                                   value="{{ old('initial_acquisition_date') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <div>
                            <label for="initial_source" class="block text-sm font-medium text-slate-700 mb-1">Source</label>
                            <select id="initial_source" name="initial_source"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                                <option value="">Unspecified</option>
                                @foreach($sources as $value => $label)
                                    <option value="{{ $value }}" @selected(old('initial_source') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="initial_cost" class="block text-sm font-medium text-slate-700 mb-1">Cost (PHP)</label>
                            <input id="initial_cost" name="initial_cost" type="number" step="0.01" min="0"
                                   value="{{ old('initial_cost') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        </div>

                        <div>
                            <label for="initial_condition" class="block text-sm font-medium text-slate-700 mb-1">Condition</label>
                            <select id="initial_condition" name="initial_condition"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                                @foreach($conditions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('initial_condition', 'good') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex items-center gap-3">
                @include('layouts.btn', [
                    'label' => $isEdit ? 'Save Changes' : 'Save Book',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'class' => 'px-6 py-2.5',
                ])
                @include('layouts.btn', [
                    'label' => 'Cancel',
                    'href' => $isEdit ? route('books.show', $book) : route('books.index'),
                    'variant' => 'secondary',
                    'class' => 'px-5 py-2.5',
                ])
            </div>
        </form>
    </div>

    <script>
        const filterInput = document.getElementById('author-filter');
        if (filterInput) {
            filterInput.addEventListener('input', () => {
                const term = filterInput.value.toLowerCase().trim();
                document.querySelectorAll('.author-option').forEach((label) => {
                    label.classList.toggle('hidden', term !== '' && !label.dataset.name.includes(term));
                });
            });
        }
    </script>
@endsection