@extends('layouts.app')

@section('title', 'Authors')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Authors</h1>
            <p class="text-sm text-slate-500">Maintain normalized author entries to avoid duplicate spellings across titles.</p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
            <a href="{{ route('authors.index') }}"
               class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Active
            </a>
            <a href="{{ route('authors.index', ['archived' => 1]) }}"
               class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Archived
            </a>
        </div>
    </div>

    @unless($archived)
        <div class="rounded-xl bg-white border border-slate-200 p-5 mb-6">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Add Author</h2>

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('authors.store') }}" class="flex flex-col sm:flex-row gap-3">
                @csrf

                <div class="flex-1">
                    <label for="full_name" class="block text-xs font-medium text-slate-600 mb-1">Full Name *</label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required
                           placeholder="e.g., José Rizal"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="w-full sm:w-auto rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 transition cursor-pointer">
                        Add Author
                    </button>
                </div>
            </form>
        </div>
    @endunless

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('authors.index') }}" class="flex gap-2 flex-1 max-w-md">
                @if($archived)
                    <input type="hidden" name="archived" value="1">
                @endif
                <input type="text" name="q" value="{{ $search }}" placeholder="Search author name..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
                    Filter
                </button>
                @if($search !== '')
                    <a href="{{ route('authors.index', $archived ? ['archived' => 1] : []) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center">
                        Clear
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500">{{ $authors->total() }} {{ $archived ? 'archived' : 'active' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Full Name</th>
                        <th class="px-5 py-3 font-medium text-right">Books</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($authors as $author)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $author->full_name }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $author->books_count }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if($archived)
                                    <form method="POST" action="{{ route('authors.restore', $author->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('authors.edit', $author) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('authors.destroy', $author) }}" class="inline"
                                          onsubmit="return confirm('Archive this author?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                            Archive
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} authors found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($authors->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $authors->links() }}
            </div>
        @endif
    </div>
@endsection