@extends('layouts.app')

@section('title', 'Edit Category')

@section('content')
    <div class="max-w-xl">
        <a href="{{ route('categories.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Categories</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">Edit Category</h1>

        <div class="mt-5 rounded-xl bg-white border border-slate-200 p-6">
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Category Name *</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="lc_class_prefix" class="block text-sm font-medium text-slate-700 mb-1">LC Class Prefix</label>
                    <input id="lc_class_prefix" name="lc_class_prefix" type="text" value="{{ old('lc_class_prefix', $category->lc_class_prefix) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">{{ old('description', $category->description) }}</textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 cursor-pointer">
                        Save Changes
                    </button>
                    <a href="{{ route('categories.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection