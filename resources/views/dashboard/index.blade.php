@extends('layouts.app')

@section('title', 'Dashboard Overview')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Dashboard Overview</h1>
            <p class="text-sm text-slate-500">
                Real-time summary of library holdings, active loans, and borrower activity.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 rounded-lg bg-white border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-600">
            <span>{{ now()->format('F j, Y') }}</span>
            <span class="text-slate-300">&bull;</span>
            <span>SY {{ $schoolYear }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl bg-white border border-slate-200 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Book Copies</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($totalCopies) }}</p>
            <p class="mt-1 text-xs font-medium text-emerald-600">{{ number_format($availableCopies) }} currently on shelf</p>
        </div>

        <div class="rounded-xl bg-white border border-slate-200 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Currently Borrowed</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($currentlyBorrowed) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($issuedToday) }} issued today</p>
        </div>

        <div class="rounded-xl border p-5 {{ $overdueCount > 0 ? 'bg-amber-50 border-amber-200' : 'bg-white border-slate-200' }}">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Overdue Books</p>
            <p class="mt-2 text-3xl font-bold {{ $overdueCount > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ number_format($overdueCount) }}
            </p>
            <p class="mt-1 text-xs {{ $overdueCount > 0 ? 'text-amber-800' : 'text-slate-500' }}">
                {{ $overdueCount > 0 ? 'Requires adviser follow-up' : 'No overdue items' }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-slate-200 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Borrowers</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($totalBorrowers) }}</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ number_format($studentCount) }} Students &bull; {{ number_format($teacherCount) }} Teachers
            </p>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 p-5 mb-6">
        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700 mb-3">
            Quick Book Availability Inquiry
        </p>

        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text"
                   name="q"
                   value="{{ $searchQuery }}"
                   placeholder="Search by title, author, ISBN, call number, topic, or accession number..."
                   class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
            <button type="submit"
                    class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2 transition cursor-pointer">
                Search
            </button>
            @if($searchQuery !== '')
                <a href="{{ route('dashboard') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50 text-center">
                    Clear
                </a>
            @endif
        </form>

        @if($searchQuery !== '')
            <div class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                @forelse($searchResults as $book)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <a href="{{ route('books.show', $book) }}"
                                class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                                    {{ $book->title }}
                            </a>
                            <p class="text-xs text-slate-500">
                                {{ $book->authors->pluck('full_name')->implode(', ') ?: 'No author listed' }}
                                @if($book->call_number) &bull; Call No: {{ $book->call_number }} @endif
                                @if($book->isbn) &bull; ISBN: {{ $book->isbn }} @endif
                            </p>
                        </div>

                        <span class="inline-flex items-center self-start sm:self-center rounded-full px-3 py-1 text-xs font-semibold {{ $book->available_copies_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            {{ $book->available_copies_count }} / {{ $book->copies_count }} Available
                        </span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">No catalog entries matched "{{ $searchQuery }}".</p>
                @endforelse
            </div>
        @endif
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-900">Recent Borrowing &amp; Return Transactions</h2>
            <p class="text-xs text-slate-500">Latest circulation activity recorded at the front desk</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Accession No.</th>
                        <th class="px-5 py-3 font-medium">Book Title</th>
                        <th class="px-5 py-3 font-medium">Borrower</th>
                        <th class="px-5 py-3 font-medium">Due Date</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentLoanItems as $item)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-700">
                                {{ $item->bookCopy?->accession_number ?? '—' }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ $item->bookCopy?->book?->title ?? 'Archived Title' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $item->loan?->borrower?->full_name ?? 'Archived Borrower' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $item->due_date?->format('M j, Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                @if($item->is_overdue)
                                    <span class="inline-flex rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                                        Overdue ({{ $item->days_overdue }}d)
                                    </span>
                                @elseif($item->status === 'returned')
                                    <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                        Returned
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                No borrowing transactions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection