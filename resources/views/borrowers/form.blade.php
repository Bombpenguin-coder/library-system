@extends('layouts.app')

@php
    $isEdit = isset($borrower) && $borrower !== null;
@endphp

@section('title', $isEdit ? 'Edit Borrower' : 'Add Borrower')

@section('content')
    <div class="max-w-4xl space-y-6">
        <div>
            <a href="{{ route('borrowers.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                &larr; Back to Borrowers
            </a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">
                {{ $isEdit ? 'Edit Borrower' : 'Add New Borrower' }}
            </h1>
        </div>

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
              action="{{ $isEdit ? route('borrowers.update', $borrower) : route('borrowers.store') }}"
              class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="rounded-xl bg-white border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="borrower_number" class="block text-sm font-medium text-slate-700 mb-1">Borrower No. *</label>
                    <input id="borrower_number" name="borrower_number" type="text" required
                           value="{{ old('borrower_number', $borrower->borrower_number ?? '') }}"
                           placeholder="e.g., BRW-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="borrower_type_id" class="block text-sm font-medium text-slate-700 mb-1">Borrower Type *</label>
                    <select id="borrower_type_id" name="borrower_type_id" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">Select type...</option>
                        @foreach($borrowerTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) old('borrower_type_id', $borrower->borrower_type_id ?? '') === (string) $type->id)>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sgk_reference" class="block text-sm font-medium text-slate-700 mb-1">SGK Reference</label>
                    <input id="sgk_reference" name="sgk_reference" type="text"
                           value="{{ old('sgk_reference', $borrower->sgk_reference ?? '') }}"
                           placeholder="Optional"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="first_name" class="block text-sm font-medium text-slate-700 mb-1">First Name *</label>
                    <input id="first_name" name="first_name" type="text" required
                           value="{{ old('first_name', $borrower->first_name ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="middle_name" class="block text-sm font-medium text-slate-700 mb-1">Middle Name</label>
                    <input id="middle_name" name="middle_name" type="text"
                           value="{{ old('middle_name', $borrower->middle_name ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="last_name" class="block text-sm font-medium text-slate-700 mb-1">Last Name *</label>
                    <input id="last_name" name="last_name" type="text" required
                           value="{{ old('last_name', $borrower->last_name ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="department_id" class="block text-sm font-medium text-slate-700 mb-1">Department / Strand</label>
                    <select id="department_id" name="department_id"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">None / Unspecified</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((string) old('department_id', $borrower->department_id ?? '') === (string) $dept->id)>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="grade_level_id" class="block text-sm font-medium text-slate-700 mb-1">Grade Level</label>
                    <select id="grade_level_id" name="grade_level_id"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">None / N/A</option>
                        @foreach($gradeLevels as $grade)
                            <option value="{{ $grade->id }}" @selected((string) old('grade_level_id', $borrower->grade_level_id ?? '') === (string) $grade->id)>
                                {{ $grade->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="section_id" class="block text-sm font-medium text-slate-700 mb-1">Section</label>
                    <select id="section_id" name="section_id"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        <option value="">None / N/A</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" @selected((string) old('section_id', $borrower->section_id ?? '') === (string) $section->id)>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="contact_number" class="block text-sm font-medium text-slate-700 mb-1">Contact Number</label>
                    <input id="contact_number" name="contact_number" type="text"
                           value="{{ old('contact_number', $borrower->contact_number ?? '') }}"
                           placeholder="e.g., 0917-123-4567"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input id="email" name="email" type="email"
                           value="{{ old('email', $borrower->email ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $borrower->status ?? 'active') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @include('layouts.btn', [
                    'label' => $isEdit ? 'Save Changes' : 'Save Borrower',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'class' => 'px-6 py-2.5',
                ])
                @include('layouts.btn', [
                    'label' => 'Cancel',
                    'href' => route('borrowers.index'),
                    'variant' => 'secondary',
                    'class' => 'px-5 py-2.5',
                ])
            </div>
        </form>
    </div>
@endsection
