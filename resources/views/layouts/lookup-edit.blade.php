@extends('layouts.app')

@section('title', $title ?? 'Edit')

@section('content')
    <div class="max-w-xl">
        <a href="{{ $backRoute }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
            &larr; {{ $backLabel ?? 'Back' }}
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $heading ?? 'Edit' }}</h1>

        <div class="mt-5 rounded-xl bg-white border border-slate-200 p-6">
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ $action }}" class="space-y-4">
                @csrf
                @method('PUT')

                @foreach($fields ?? [] as $field)
                    @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $value = old($name, $field['value'] ?? '');
                        $inputClass = 'w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none';
                    @endphp

                    <div>
                        <label for="{{ $name }}" class="block text-sm font-medium text-slate-700 mb-1">
                            {{ $field['label'] }} @if(!empty($field['required']))*@endif
                        </label>

                        @if($type === 'textarea')
                            <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}"
                                      @if(!empty($field['required'])) required @endif
                                      class="{{ $inputClass }}">{{ $value }}</textarea>
                        @else
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
                                   @if(!empty($field['required'])) required @endif
                                   class="{{ $inputClass }}">
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center gap-3 pt-2">
                    @include('layouts.btn', ['label' => 'Save Changes', 'type' => 'submit', 'variant' => 'primary'])
                    @include('layouts.btn', ['label' => 'Cancel', 'href' => $backRoute, 'variant' => 'secondary'])
                </div>
            </form>
        </div>
    </div>
@endsection