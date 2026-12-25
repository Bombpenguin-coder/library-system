<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookCopyController extends Controller
{
    public const SOURCES = [
        'purchased' => 'Purchased',
        'donated' => 'Donated',
        'other' => 'Other',
    ];

    public const CONDITIONS = [
        'good' => 'Good',
        'worn' => 'Worn',
        'damaged' => 'Damaged',
    ];

    public const EDITABLE_STATUSES = [
        'available' => 'Available',
        'for_repair' => 'For Repair',
        'damaged' => 'Damaged',
        'lost' => 'Lost',
        'retired' => 'Retired',
    ];

    public const ALL_STATUSES = [
        'available' => 'Available',
        'borrowed' => 'Borrowed',
        'for_repair' => 'For Repair',
        'damaged' => 'Damaged',
        'lost' => 'Lost',
        'retired' => 'Retired',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $archived = $request->boolean('archived');

        $copies = BookCopy::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->with([
                'book' => fn ($query) => $query->withTrashed(),
                'book.authors',
                'activeLoanItem.loan.borrower' => fn ($query) => $query->withTrashed(),
                'lastLoanItem.loan.borrower' => fn ($query) => $query->withTrashed(),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('accession_number', 'like', $like)
                        ->orWhere('barcode', 'like', $like)
                        ->orWhere('shelf_location', 'like', $like)
                        ->orWhereHas('book', function ($bookQuery) use ($like) {
                            $bookQuery->where('title', 'like', $like)
                                ->orWhere('isbn', 'like', $like)
                                ->orWhere('call_number', 'like', $like)
                                ->orWhereHas('authors', fn ($authorQuery) => $authorQuery->where('full_name', 'like', $like));
                        });
                });
            })
            ->when($status !== '' && array_key_exists($status, self::ALL_STATUSES),
                fn ($query) => $query->where('status', $status))
            ->orderBy('accession_number')
            ->paginate(20)
            ->withQueryString();

        $allStatuses = self::ALL_STATUSES;

        return view('copies.index', compact('copies', 'search', 'status', 'archived', 'allStatuses'));
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'accession_number' => ['required', 'string', 'max:100', Rule::unique('book_copies', 'accession_number')],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('book_copies', 'barcode')],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date'],
            'source' => ['nullable', Rule::in(array_keys(self::SOURCES))],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'condition' => ['required', Rule::in(array_keys(self::CONDITIONS))],
            'status' => ['required', Rule::in(array_keys(self::EDITABLE_STATUSES))],
            'status_remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'accession_number.unique' => 'That accession number already exists (check Archived copies if it is hidden).',
            'barcode.unique' => 'That barcode is already assigned to another copy.',
        ]);

        $copy = $book->copies()->create([
            'accession_number' => trim($validated['accession_number']),
            'barcode' => isset($validated['barcode']) ? trim($validated['barcode']) : null,
            'shelf_location' => $validated['shelf_location'] ?? null,
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'source' => $validated['source'] ?? null,
            'cost' => $validated['cost'] ?? null,
            'condition' => $validated['condition'],
            'status' => $validated['status'],
            'status_remarks' => $validated['status_remarks'] ?? null,
        ]);

        AuditLog::record(
            'copy.created',
            'book_copies',
            $copy->id,
            null,
            $copy->only(['book_id', 'accession_number', 'barcode', 'status', 'condition'])
        );

        return redirect()
            ->route('books.show', $book)
            ->with('status', "Copy \"{$copy->accession_number}\" added.");
    }

    public function edit(BookCopy $copy): View
    {
        $copy->load([
            'book' => fn ($query) => $query->withTrashed(),
            'activeLoanItem.loan.borrower' => fn ($query) => $query->withTrashed(),
        ]);

        $isBorrowed = $copy->status === 'borrowed' || $copy->activeLoanItem !== null;

        return view('copies.edit', [
            'copy' => $copy,
            'isBorrowed' => $isBorrowed,
            'sources' => self::SOURCES,
            'conditions' => self::CONDITIONS,
            'editableStatuses' => self::EDITABLE_STATUSES,
        ]);
    }

    public function update(Request $request, BookCopy $copy): RedirectResponse
    {
        $isBorrowed = $copy->status === 'borrowed' || $copy->activeLoanItem()->exists();

        $rules = [
            'accession_number' => [
                'required', 'string', 'max:100',
                Rule::unique('book_copies', 'accession_number')->ignore($copy->id),
            ],
            'barcode' => [
                'nullable', 'string', 'max:100',
                Rule::unique('book_copies', 'barcode')->ignore($copy->id),
            ],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date'],
            'source' => ['nullable', Rule::in(array_keys(self::SOURCES))],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'condition' => ['required', Rule::in(array_keys(self::CONDITIONS))],
            'status_remarks' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $isBorrowed) {
            $rules['status'] = ['required', Rule::in(array_keys(self::EDITABLE_STATUSES))];
        }

        $validated = $request->validate($rules, [
            'accession_number.unique' => 'That accession number already exists (check Archived copies if it is hidden).',
            'barcode.unique' => 'That barcode is already assigned to another copy.',
        ]);

        if ($isBorrowed && $request->filled('status') && $request->input('status') !== 'borrowed') {
            return back()
                ->withErrors(['status' => 'This copy is currently borrowed. Process its return under Transactions before changing its status.'])
                ->withInput();
        }

        $old = $copy->only(['accession_number', 'barcode', 'shelf_location', 'condition', 'status', 'status_remarks']);

        $copy->update([
            'accession_number' => trim($validated['accession_number']),
            'barcode' => isset($validated['barcode']) ? trim($validated['barcode']) : null,
            'shelf_location' => $validated['shelf_location'] ?? null,
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'source' => $validated['source'] ?? null,
            'cost' => $validated['cost'] ?? null,
            'condition' => $validated['condition'],
            'status' => $isBorrowed ? 'borrowed' : $validated['status'],
            'status_remarks' => $validated['status_remarks'] ?? null,
        ]);

        AuditLog::record(
            'copy.updated',
            'book_copies',
            $copy->id,
            $old,
            $copy->only(['accession_number', 'barcode', 'shelf_location', 'condition', 'status', 'status_remarks'])
        );

        return redirect()
            ->route('books.show', $copy->book_id)
            ->with('status', "Copy \"{$copy->accession_number}\" updated.");
    }

    public function destroy(BookCopy $copy): RedirectResponse
    {
        if ($copy->status === 'borrowed' || $copy->activeLoanItem()->exists()) {
            return back()->with('error', "Cannot archive copy \"{$copy->accession_number}\" while it is currently borrowed.");
        }

        $bookId = $copy->book_id;
        $copy->delete();

        AuditLog::record('copy.archived', 'book_copies', $copy->id);

        return redirect()
            ->route('books.show', $bookId)
            ->with('status', "Copy \"{$copy->accession_number}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $copy = BookCopy::onlyTrashed()->findOrFail($id);
        $copy->restore();

        AuditLog::record('copy.restored', 'book_copies', $copy->id);

        return redirect()
            ->route('books.show', ['book' => $copy->book_id, 'archived_copies' => 1])
            ->with('status', "Copy \"{$copy->accession_number}\" restored.");
    }
}