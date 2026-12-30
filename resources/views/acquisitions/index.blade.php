@extends('layouts.app')

@section('title', 'Acquisitions')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Acquisitions</h1>
            <p class="text-sm text-slate-500">Record and inquire about acquired books, suppliers, dates, and methods.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3 items-start">
        <!-- Record Acquisition Form -->
        <div class="rounded-xl bg-white border border-slate-200 p-5 lg:col-span-1">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Record Acquisition</h2>

            <form method="POST" action="{{ route('acquisitions.store') }}" class="space-y-3.5">
                @csrf

                <div>
                    <label for="reference_no" class="block text-xs font-medium text-slate-700 mb-1">Reference / PO No.</label>
                    <input id="reference_no" name="reference_no" type="text" required
                           value="{{ old('reference_no') }}" placeholder="ACQ-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="supplier_id" class="block text-xs font-medium text-slate-700 mb-1">Supplier</label>
                    <select id="supplier_id" name="supplier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select supplier (optional)</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->code }} — {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="acquired_at" class="block text-xs font-medium text-slate-700 mb-1">Acquisition Date</label>
                        <input id="acquired_at" name="acquired_at" type="date" required
                               value="{{ old('acquired_at', now()->toDateString()) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label for="acquisition_method" class="block text-xs font-medium text-slate-700 mb-1">Method</label>
                        <select id="acquisition_method" name="acquisition_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (['purchase' => 'Purchase', 'donation' => 'Donation', 'exchange' => 'Exchange', 'grant' => 'Grant'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('acquisition_method', 'purchase') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="book_id" class="block text-xs font-medium text-slate-700 mb-1">Book Title</label>
                    <select id="book_id" name="book_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select book</option>
                        @foreach ($books as $b)
                            <option value="{{ $b->id }}" @selected(old('book_id') == $b->id)>{{ $b->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="quantity" class="block text-xs font-medium text-slate-700 mb-1">Quantity</label>
                        <input id="quantity" name="quantity" type="number" min="1" max="500" required
                               value="{{ old('quantity', 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="unit_cost" class="block text-xs font-medium text-slate-700 mb-1">Unit Cost (₱)</label>
                        <input id="unit_cost" name="unit_cost" type="number" step="0.01" min="0" required
                               value="{{ old('unit_cost', '0.00') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="received" @selected(old('status', 'received') === 'received')>Received</option>
                            <option value="draft" @selected(old('status') === 'draft')>Draft</option>
                            <option value="cancelled" @selected(old('status') === 'cancelled')>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label for="accession_prefix" class="block text-xs font-medium text-slate-700 mb-1">Accession Prefix</label>
                        <input id="accession_prefix" name="accession_prefix" type="text"
                               value="{{ old('accession_prefix', 'ACC') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                    <input type="checkbox" name="create_copies" value="1" @checked(old('create_copies', true)) class="rounded border-slate-300">
                    Generate book copies when status is Received
                </label>

                <div>
                    <label for="remarks" class="block text-xs font-medium text-slate-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('remarks') }}</textarea>
                </div>

                @include('layouts.btn', [
                    'label' => 'Save Acquisition',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'class' => 'w-full text-xs py-2.5',
                ])
            </form>
        </div>

        <!-- Inquiry & History Table -->
        <div class="lg:col-span-2 space-y-4">
            <form method="GET" action="{{ route('acquisitions.index') }}"
                  class="rounded-xl bg-white border border-slate-200 p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <input type="text" name="search" value="{{ $search }}" placeholder="Ref #, supplier, book..."
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm lg:col-span-2">

                <select name="supplier_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Suppliers</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected((string) $supplierId === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>

                <select name="method" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Methods</option>
                    @foreach (['purchase' => 'Purchase', 'donation' => 'Donation', 'exchange' => 'Exchange', 'grant' => 'Grant'] as $val => $label)
                        <option value="{{ $val }}" @selected($method === $val)>{{ $label }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white flex-1 cursor-pointer">Filter</button>
                    <a href="{{ route('acquisitions.index') }}" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs text-slate-600">Reset</a>
                </div>
            </form>

            <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Ref #</th>
                                <th class="px-4 py-3 font-semibold">Supplier</th>
                                <th class="px-4 py-3 font-semibold">Items</th>
                                <th class="px-4 py-3 font-semibold">Date &amp; Method</th>
                                <th class="px-4 py-3 font-semibold text-right">Total</th>
                                <th class="px-4 py-3 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($acquisitions as $acq)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $acq->reference_no }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-700">{{ $acq->supplier?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        @foreach ($acq->items as $item)
                                            <div>{{ $item->book?->title ?? 'Book #' . $item->book_id }} ({{ $item->quantity }})</div>
                                        @endforeach
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        <div>{{ $acq->acquired_at?->format('Y-m-d') }}</div>
                                        <span class="text-slate-400 uppercase">{{ $acq->acquisition_method }} · {{ $acq->status }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-900">
                                        ₱{{ number_format((float) $acq->total_cost, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('acquisitions.destroy', $acq) }}"
                                              onsubmit="return confirm('Archive this acquisition?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                        No acquisitions recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($acquisitions->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $acquisitions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection