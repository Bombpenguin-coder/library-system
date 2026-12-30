<?php

namespace App\Http\Controllers;

use App\Models\Acquisition;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcquisitionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $supplierId = $request->query('supplier_id');
        $method = $request->query('method');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = Acquisition::with(['supplier', 'items.book'])
            ->latest('acquired_at')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('items.book', fn ($b) => $b->where('title', 'like', "%{$search}%"));
            });
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($method) {
            $query->where('acquisition_method', $method);
        }

        if ($dateFrom) {
            $query->whereDate('acquired_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('acquired_at', '<=', $dateTo);
        }

        $acquisitions = $query->paginate(15)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get(['id', 'code', 'name']);
        $books = Book::orderBy('title')->get(['id', 'title']);

        return view('acquisitions.index', compact(
            'acquisitions',
            'suppliers',
            'books',
            'search',
            'supplierId',
            'method',
            'dateFrom',
            'dateTo'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:50', Rule::unique('acquisitions', 'reference_no')],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'acquired_at' => ['required', 'date'],
            'acquisition_method' => ['required', Rule::in(['purchase', 'donation', 'exchange', 'grant'])],
            'status' => ['required', Rule::in(['draft', 'received', 'cancelled'])],
            'book_id' => ['required', 'exists:books,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'accession_prefix' => ['nullable', 'string', 'max:40'],
            'create_copies' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $acquisition = DB::transaction(function () use ($validated, $request) {
            $lineTotal = round((int) $validated['quantity'] * (float) $validated['unit_cost'], 2);

            $acq = Acquisition::create([
                'reference_no' => $validated['reference_no'],
                'supplier_id' => $validated['supplier_id'] ?? null,
                'acquired_at' => $validated['acquired_at'],
                'acquisition_method' => $validated['acquisition_method'],
                'status' => $validated['status'],
                'total_cost' => $lineTotal,
                'remarks' => $validated['remarks'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            $acq->items()->create([
                'book_id' => $validated['book_id'],
                'quantity' => $validated['quantity'],
                'unit_cost' => $validated['unit_cost'],
                'line_total' => $lineTotal,
                'accession_prefix' => $validated['accession_prefix'] ?? null,
            ]);

            if ($request->boolean('create_copies') && $validated['status'] === 'received' && Schema::hasTable('book_copies')) {
                $prefix = trim((string) ($validated['accession_prefix'] ?? 'ACC'));
                for ($i = 1; $i <= (int) $validated['quantity']; $i++) {
                    $accession = sprintf('%s-%s-%03d', $prefix, $acq->id, $i);
                    $payload = ['book_id' => $validated['book_id']];

                    if (Schema::hasColumn('book_copies', 'accession_number')) {
                        $payload['accession_number'] = $accession;
                    }
                    if (Schema::hasColumn('book_copies', 'status')) {
                        $payload['status'] = 'available';
                    }

                    BookCopy::firstOrCreate(
                        Schema::hasColumn('book_copies', 'accession_number')
                            ? ['accession_number' => $accession]
                            : $payload,
                        $payload
                    );
                }
            }

            return $acq;
        });

        AuditLog::record('acquisition.created', 'acquisitions', $acquisition->id, null, [
            'reference_no' => $acquisition->reference_no,
            'total_cost' => $acquisition->total_cost,
            'status' => $acquisition->status,
        ]);

        return redirect()
            ->route('acquisitions.index')
            ->with('status', 'Acquisition recorded successfully.');
    }

    public function destroy(Acquisition $acquisition): RedirectResponse
    {
        $oldValues = $acquisition->toArray();
        $acquisition->delete();

        AuditLog::record('acquisition.archived', 'acquisitions', $acquisition->id, $oldValues, null);

        return redirect()
            ->route('acquisitions.index')
            ->with('status', 'Acquisition archived.');
    }
}