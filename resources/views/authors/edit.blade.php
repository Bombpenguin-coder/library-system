@extends('layouts.app')

@section('title', 'Edit Author')

@section('content')
    <div class="max-w-xl">
        <a href="{{ route('authors.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Authors</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">Edit Author</h1>

        <div class="mt-5 rounded-xl bg-white border border-slate-200 p-6">
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('authors.update', $author) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="full_name" class="block text-sm font-medium text-slate-700 mb-1">Full Name *</label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $author->full_name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 cursor-pointer">
                        Save Changes
                    </button>
                    <a href="{{ route('authors.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection