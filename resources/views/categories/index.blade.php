@extends('layouts.app')

@section('title', 'Categories')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Categories</h1>
            <p class="text-sm text-slate-500">Manage Library of Congress (LC) subject classifications for the catalog.</p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
            <a href="{{ route('categories.index') }}"
               class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Active
            </a>
            <a href="{{ route('categories.index', ['archived' => 1]) }}"
               class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Archived
            </a>
        </div>
    </div>

    @unless($archived)
        <div class="rounded-xl bg-white border border-slate-200 p-5 mb-6">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Add Category</h2>

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('categories.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                @csrf

                <div class="md:col-span-4">
                    <label for="name" class="block text-xs font-medium text-slate-600 mb-1">Category Name *</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                           placeholder="e.g., Mathematics & Computer Science"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="lc_class_prefix" class="block text-xs font-medium text-slate-600 mb-1">LC Prefix</label>
                    <input id="lc_class_prefix" name="lc_class_prefix" type="text" value="{{ old('lc_class_prefix') }}"
                           placeholder="e.g., QA"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-4">
                    <label for="description" class="block text-xs font-medium text-slate-600 mb-1">Description</label>
                    <input id="description" name="description" type="text" value="{{ old('description') }}"
                           placeholder="Optional scope or shelf note"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="md:col-span-2 flex items-end">
                    @include('layouts.btn', ['label' => 'Add Category', 'type' => 'submit', 'variant' => 'primary', 'class' => 'w-full'])
                </div>
            </form>
        </div>
    @endunless

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        @include('layouts.lookup-index-toolbar', [
            'action' => route('categories.index'),
            'routeName' => 'categories.index',
            'archived' => $archived,
            'search' => $search,
            'placeholder' => 'Search name or LC prefix...',
            'total' => $categories->total(),
        ])

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">LC Prefix</th>
                        <th class="px-5 py-3 font-medium">Description</th>
                        <th class="px-5 py-3 font-medium text-right">Books</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $category)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $category->name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $category->lc_class_prefix ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $category->description ?: '—' }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $category->books_count }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if($archived)
                                    <form method="POST" action="{{ route('categories.restore', $category->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('categories.edit', $category) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline"
                                          onsubmit="return confirm('Archive this category?')">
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
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} categories found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection