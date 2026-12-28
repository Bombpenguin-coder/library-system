@extends('layouts.app')

@section('title', 'Borrowers')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Borrowers</h1>
            <p class="text-sm text-slate-500">Manage student and teacher borrower records, academic links, and borrowing status.</p>
        </div>

        <div class="flex items-center gap-3">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 text-xs font-medium">
                <a href="{{ route('borrowers.index') }}"
                   class="px-3 py-1.5 rounded-md {{ ! $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Active
                </a>
                <a href="{{ route('borrowers.index', ['archived' => 1]) }}"
                   class="px-3 py-1.5 rounded-md {{ $archived ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Archived
                </a>
            </div>

            @if(auth()->user()->hasPermission('borrowers.manage') && ! $archived)
                @include('layouts.btn', [
                    'label' => '+ Add Borrower',
                    'href' => route('borrowers.create'),
                    'variant' => 'primary',
                    'class' => 'text-xs px-4 py-2',
                ])
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Total Active Borrowers</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $counts['total'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Students</p>
            <p class="mt-1 text-2xl font-bold text-indigo-700">{{ $counts['students'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Teachers</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $counts['teachers'] }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase text-slate-500">Suspended / Inactive</p>
            <p class="mt-1 text-2xl font-bold text-rose-600">{{ $counts['restricted'] }}</p>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ route('borrowers.index') }}" class="flex flex-col sm:flex-row gap-2 flex-1">
                @if($archived)
                    <input type="hidden" name="archived" value="1">
                @endif

                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Search borrower no., name, email, or contact..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">

                <select name="borrower_type_id"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Types</option>
                    @foreach($borrowerTypes as $type)
                        <option value="{{ $type->id }}" @selected((string) $typeId === (string) $type->id)>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    <option value="">All Status</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium px-4 py-1.5 cursor-pointer">
                    Filter
                </button>

                @if($search !== '' || $typeId || $status !== '')
                    <a href="{{ route('borrowers.index', $archived ? ['archived' => 1] : []) }}"
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                        Clear
                    </a>
                @endif
            </form>

            <span class="text-xs text-slate-500 whitespace-nowrap">{{ $borrowers->total() }} {{ $archived ? 'archived' : 'active' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Borrower No.</th>
                        <th class="px-5 py-3 font-medium">Full Name</th>
                        <th class="px-5 py-3 font-medium">Type</th>
                        <th class="px-5 py-3 font-medium">Grade / Dept / Section</th>
                        <th class="px-5 py-3 font-medium">Contact</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($borrowers as $borrower)
                        @php
                            $badgeKey = match($borrower->status) {
                                'active' => 'available',
                                'suspended' => 'lost',
                                default => 'archived',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-700">
                                <div>{{ $borrower->borrower_number }}</div>
                                @if($borrower->sgk_reference)
                                    <div class="text-slate-400">SGK: {{ $borrower->sgk_reference }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $borrower->full_name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $borrower->borrowerType?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                {{ collect([$borrower->gradeLevel?->name, $borrower->department?->name, $borrower->section?->name])->filter()->implode(' · ') ?: '—' }}
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                <div>{{ $borrower->contact_number ?: '—' }}</div>
                                @if($borrower->email)
                                    <div class="text-slate-400">{{ $borrower->email }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @include('layouts.status-badge', [
                                    'status' => $badgeKey,
                                    'label' => $statuses[$borrower->status] ?? ucfirst($borrower->status),
                                ])
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if(auth()->user()->hasPermission('borrowers.manage'))
                                    @if($archived)
                                        <form method="POST" action="{{ route('borrowers.restore', $borrower->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                                Restore
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('borrowers.edit', $borrower) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('borrowers.destroy', $borrower) }}" class="inline"
                                              onsubmit="return confirm('Archive borrower {{ $borrower->full_name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                                Archive
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">
                                No {{ $archived ? 'archived' : 'active' }} borrowers matched your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($borrowers->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $borrowers->links() }}
            </div>
        @endif
    </div>
@endsection