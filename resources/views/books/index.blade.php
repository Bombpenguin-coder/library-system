@extends('layouts.app')

@section('title', 'Books & Copies')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Books &amp; Copies</h1>
            <p class="text-sm text-slate-500">Catalog library titles and manage physical accession numbers.</p>
        </div>

        <div class="flex items-center gap-3">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
                <a href="{{ route('books.index') }}"
                   class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Active
                </a>
                <a href="{{ route('books.index', ['archived' => 1]) }}"
                   class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Archived
                </a>
            </div>

            @if(auth()->user()->hasPermission('books.manage') && ! $archived)
                <a href="{{ route('books.create') }}"
                   class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium px-4 py-2 transition">
                    + Add Book
                </a>
            @endif
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ route('books.index') }}" class="flex flex-col sm:flex-row gap-2 flex-1">
                @if($archived)
                    <input type="hidden" name="archived" value="1">
                @endif

                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Search title, author, ISBN, call no., topic, or accession no..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                <select name="category_id"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <select name="material_type"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Types</option>
                    @foreach($materialTypes as $value => $label)
                        <option value="{{ $value }}" @selected($materialType === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
                    Filter
                </button>

                @if($search !== '' || $categoryId || $materialType !== '')
                    <a href="{{ route('books.index', $archived ? ['archived' => 1] : []) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                        Clear
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500 whitespace-nowrap">{{ $books->total() }} {{ $archived ? 'archived' : 'active' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Title / Authors</th>
                        <th class="px-5 py-3 font-medium">Category</th>
                        <th class="px-5 py-3 font-medium">Call No. / ISBN</th>
                        <th class="px-5 py-3 font-medium">Type</th>
                        <th class="px-5 py-3 font-medium">Availability</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($books as $book)
                        <tr>
                            <td class="px-5 py-3">
                                @if($archived)
                                    <p class="font-medium text-slate-900">{{ $book->title }}</p>
                                @else
                                    <a href="{{ route('books.show', $book) }}" class="font-medium text-indigo-700 hover:text-indigo-900 hover:underline">
                                        {{ $book->title }}
                                    </a>
                                @endif
                                <p class="text-xs text-slate-500">
                                    {{ $book->authors->pluck('full_name')->implode(', ') ?: 'No author listed' }}
                                    @if($book->copyright_year) &bull; &copy;{{ $book->copyright_year }} @endif
                                </p>
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $book->category?->name ?? '—' }}
                                @if($book->category?->lc_class_prefix)
                                    <span class="block text-[11px] font-mono text-slate-400">LC: {{ $book->category->lc_class_prefix }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">
                                <div>{{ $book->call_number ?: '—' }}</div>
                                @if($book->isbn)
                                    <div class="text-slate-400">{{ $book->isbn }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $materialTypes[$book->material_type] ?? ucfirst($book->material_type) }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $book->available_copies_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                    {{ $book->available_copies_count }} / {{ $book->copies_count }} Available
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if($archived)
                                    @if(auth()->user()->hasPermission('books.manage'))
                                        <form method="POST" action="{{ route('books.restore', $book->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                                Restore
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <a href="{{ route('books.show', $book) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                        Copies
                                    </a>
                                    @if(auth()->user()->hasPermission('books.manage'))
                                        <a href="{{ route('books.edit', $book) }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">
                                            Edit
                                        </a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} books matched your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($books->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection