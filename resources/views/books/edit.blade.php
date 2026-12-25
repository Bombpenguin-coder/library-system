@extends('layouts.app')

@section('title', 'Edit Book')

@section('content')
    <div class="max-w-4xl">
        <a href="{{ route('books.show', $book) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Book Details</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">Edit Book</h1>

        @if($errors->any())
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('books.update', $book) }}" class="mt-5 space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-xl bg-white border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Title *</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $book->title) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="subtitle" class="block text-sm font-medium text-slate-700 mb-1">Subtitle</label>
                    <input id="subtitle" name="subtitle" type="text" value="{{ old('subtitle', $book->subtitle) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-slate-700 mb-1">Category *</label>
                    <select id="category_id" name="category_id" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $book->category_id) == $category->id)>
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
                            <option value="{{ $value }}" @selected(old('material_type', $book->material_type) === $value)>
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
                            <option value="{{ $publisher->id }}" @selected(old('publisher_id', $book->publisher_id) == $publisher->id)>
                                {{ $publisher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="call_number" class="block text-sm font-medium text-slate-700 mb-1">LC Call Number</label>
                    <input id="call_number" name="call_number" type="text" value="{{ old('call_number', $book->call_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="isbn" class="block text-sm font-medium text-slate-700 mb-1">ISBN</label>
                    <input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book->isbn) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="edition" class="block text-sm font-medium text-slate-700 mb-1">Edition</label>
                    <input id="edition" name="edition" type="text" value="{{ old('edition', $book->edition) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="copyright_year" class="block text-sm font-medium text-slate-700 mb-1">Copyright Year</label>
                    <input id="copyright_year" name="copyright_year" type="number" min="1000" max="{{ date('Y') + 1 }}"
                           value="{{ old('copyright_year', $book->copyright_year) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="publication_year" class="block text-sm font-medium text-slate-700 mb-1">Publication Year</label>
                    <input id="publication_year" name="publication_year" type="number" min="1000" max="{{ date('Y') + 1 }}"
                           value="{{ old('publication_year', $book->publication_year) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Authors</label>
                    @if($authors->isEmpty())
                        <p class="text-xs text-slate-500 py-2">No authors added yet.</p>
                    @else
                        <input type="text" id="author-filter" placeholder="Type to filter authors..."
                               class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                        @php $checkedAuthors = array_map('intval', old('author_ids', $selectedAuthorIds)); @endphp
                        <div id="author-list" class="max-h-44 overflow-y-auto rounded-lg border border-slate-200 p-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($authors as $author)
                                <label class="author-option flex items-center gap-2 text-sm text-slate-700 cursor-pointer"
                                       data-name="{{ strtolower($author->full_name) }}">
                                    <input type="checkbox" name="author_ids[]" value="{{ $author->id }}"
                                           @checked(in_array($author->id, $checkedAuthors, true))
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
                           value="{{ old('subject_keywords', $book->subject_keywords) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Notes / Summary</label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">{{ old('description', $book->description) }}</textarea>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-6 py-2.5 cursor-pointer">
                    Save Changes
                </button>
                <a href="{{ route('books.show', $book) }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                    Cancel
                </a>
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