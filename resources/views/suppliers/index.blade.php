@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Suppliers</h1>
            <p class="text-sm text-slate-500">Manage book and library material vendors for acquisitions.</p>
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
        <!-- Create / Edit Form -->
        <div class="rounded-xl bg-white border border-slate-200 p-5 lg:col-span-1">
            <h2 class="text-base font-semibold text-slate-900 mb-4">
                {{ $editingSupplier ? 'Edit Supplier' : 'Add Supplier' }}
            </h2>

            <form method="POST"
                  action="{{ $editingSupplier ? route('suppliers.update', $editingSupplier) : route('suppliers.store') }}"
                  class="space-y-3.5">
                @csrf
                @if ($editingSupplier)
                    @method('PUT')
                @endif

                <div>
                    <label for="code" class="block text-xs font-medium text-slate-700 mb-1">Supplier Code</label>
                    <input id="code" name="code" type="text" required
                           value="{{ old('code', $editingSupplier?->code) }}"
                           placeholder="SUP-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label for="name" class="block text-xs font-medium text-slate-700 mb-1">Supplier Name</label>
                    <input id="name" name="name" type="text" required
                           value="{{ old('name', $editingSupplier?->name) }}"
                           placeholder="Rex Book Store"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label for="contact_person" class="block text-xs font-medium text-slate-700 mb-1">Contact Person</label>
                    <input id="contact_person" name="contact_person" type="text"
                           value="{{ old('contact_person', $editingSupplier?->contact_person) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input id="email" name="email" type="email"
                               value="{{ old('email', $editingSupplier?->email) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                        <input id="phone" name="phone" type="text"
                               value="{{ old('phone', $editingSupplier?->phone) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-xs font-medium text-slate-700 mb-1">Address</label>
                    <textarea id="address" name="address" rows="2"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('address', $editingSupplier?->address) }}</textarea>
                </div>

                <div>
                    <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" name="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <option value="active" @selected(old('status', $editingSupplier?->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $editingSupplier?->status) === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-medium text-slate-700 mb-1">Notes</label>
                    <textarea id="notes" name="notes" rows="2"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('notes', $editingSupplier?->notes) }}</textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    @include('layouts.btn', [
                        'label' => $editingSupplier ? 'Update Supplier' : 'Save Supplier',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'class' => 'text-xs px-4 py-2 flex-1',
                    ])
                    @if ($editingSupplier)
                        @include('layouts.btn', [
                            'label' => 'Cancel',
                            'href' => route('suppliers.index'),
                            'variant' => 'secondary',
                            'class' => 'text-xs px-3 py-2',
                        ])
                    @endif
                </div>
            </form>
        </div>

        <!-- Table & Filters -->
        <div class="lg:col-span-2 space-y-4">
            <form method="GET" action="{{ route('suppliers.index') }}"
                  class="rounded-xl bg-white border border-slate-200 p-4 flex flex-wrap items-center gap-3">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search code, name, contact, email..."
                       class="flex-1 min-w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">

                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>

                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="archived" value="1" @checked($showArchived) class="rounded border-slate-300">
                    Archived
                </label>

                <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white hover:bg-slate-800 cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('suppliers.index') }}" class="text-xs text-slate-500 hover:text-slate-800 px-2">
                    Reset
                </a>
            </form>

            <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Code</th>
                                <th class="px-4 py-3 font-semibold">Supplier</th>
                                <th class="px-4 py-3 font-semibold">Contact</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($suppliers as $supplier)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $supplier->code }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $supplier->name }}</p>
                                        @if ($supplier->address)
                                            <p class="text-xs text-slate-500 truncate max-w-xs">{{ $supplier->address }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        <p>{{ $supplier->contact_person ?? '—' }}</p>
                                        <p class="text-slate-400">{{ $supplier->phone ?: $supplier->email ?: '' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $supplier->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ ucfirst($supplier->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        @if ($supplier->trashed())
                                            <form method="POST" action="{{ route('suppliers.restore', $supplier->id) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs font-medium text-indigo-600 hover:underline cursor-pointer">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('suppliers.index', ['edit' => $supplier->id]) }}"
                                               class="text-xs font-medium text-indigo-600 hover:underline">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline"
                                                  onsubmit="return confirm('Archive this supplier?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                                    Archive
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                        No suppliers found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($suppliers->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $suppliers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection