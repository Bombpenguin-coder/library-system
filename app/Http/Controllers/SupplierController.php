<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $showArchived = $request->boolean('archived');

        $query = Supplier::query()
            ->search($search)
            ->when($showArchived, fn ($q) => $q->onlyTrashed())
            ->when($status && in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('name');

        $suppliers = $query->paginate(15)->withQueryString();
        $editingSupplier = null;

        if ($editId = $request->integer('edit')) {
            $editingSupplier = Supplier::withTrashed()->find($editId);
        }

        return view('suppliers.index', compact(
            'suppliers',
            'editingSupplier',
            'search',
            'status',
            'showArchived'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('suppliers', 'code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supplier = Supplier::create($validated);

        AuditLog::record('supplier.created', 'suppliers', $supplier->id, null, $supplier->toArray());

        return redirect()
            ->route('suppliers.index')
            ->with('status', 'Supplier added successfully.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('suppliers', 'code')->ignore($supplier->id)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldValues = $supplier->only(array_keys($validated));
        $supplier->update($validated);

        AuditLog::record('supplier.updated', 'suppliers', $supplier->id, $oldValues, $validated);

        return redirect()
            ->route('suppliers.index')
            ->with('status', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $oldValues = $supplier->toArray();
        $supplier->delete();

        AuditLog::record('supplier.archived', 'suppliers', $supplier->id, $oldValues, null);

        return redirect()
            ->route('suppliers.index')
            ->with('status', 'Supplier archived.');
    }

    public function restore(int $id): RedirectResponse
    {
        $supplier = Supplier::onlyTrashed()->findOrFail($id);
        $supplier->restore();

        AuditLog::record('supplier.restored', 'suppliers', $supplier->id, null, $supplier->toArray());

        return redirect()
            ->route('suppliers.index', ['archived' => 1])
            ->with('status', 'Supplier restored.');
    }
}
