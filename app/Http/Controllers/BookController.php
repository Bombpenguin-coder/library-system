<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookController extends Controller
{
    public const MATERIAL_TYPES = [
        'textbook' => 'Textbook',
        'storybook' => 'Storybook',
        'reference' => 'Reference Book',
        'periodical' => 'Periodical',
        'other' => 'Other',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $materialType = (string) $request->query('material_type', '');
        $archived = $request->boolean('archived');

        $books = Book::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->with(['category', 'publisher', 'authors'])
            ->withCount(['copies', 'availableCopies'])
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('title', 'like', $like)
                        ->orWhere('subtitle', 'like', $like)
                        ->orWhere('isbn', 'like', $like)
                        ->orWhere('call_number', 'like', $like)
                        ->orWhere('subject_keywords', 'like', $like)
                        ->orWhereHas('authors', fn ($authorQuery) => $authorQuery->where('full_name', 'like', $like))
                        ->orWhereHas('copies', function ($copyQuery) use ($like) {
                            $copyQuery->where('accession_number', 'like', $like)
                                ->orWhere('barcode', 'like', $like);
                        });
                });
            })
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($materialType !== '' && array_key_exists($materialType, self::MATERIAL_TYPES),
                fn ($query) => $query->where('material_type', $materialType))
            ->orderBy('title')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get();
        $materialTypes = self::MATERIAL_TYPES;

        return view('books.index', compact(
            'books',
            'categories',
            'materialTypes',
            'search',
            'categoryId',
            'materialType',
            'archived'
        ));
    }

    public function create(): View
    {
        return view('books.create', [
            'categories' => Category::query()->orderBy('name')->get(),
            'publishers' => Publisher::query()->orderBy('name')->get(),
            'authors' => Author::query()->orderBy('full_name')->get(),
            'materialTypes' => self::MATERIAL_TYPES,
            'sources' => BookCopyController::SOURCES,
            'conditions' => BookCopyController::CONDITIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $canManageCopies = $request->user()->hasPermission('copies.manage');
        $hasInitialCopy = $canManageCopies && trim((string) $request->input('initial_accession_number', '')) !== '';

        $validated = $request->validate($this->bookRules($hasInitialCopy), $this->bookMessages());

        $book = DB::transaction(function () use ($validated, $hasInitialCopy) {
            $book = Book::query()->create([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'material_type' => $validated['material_type'],
                'isbn' => $validated['isbn'] ?? null,
                'call_number' => $validated['call_number'] ?? null,
                'edition' => $validated['edition'] ?? null,
                'copyright_year' => $validated['copyright_year'] ?? null,
                'publication_year' => $validated['publication_year'] ?? null,
                'subject_keywords' => $validated['subject_keywords'] ?? null,
                'category_id' => $validated['category_id'],
                'publisher_id' => $validated['publisher_id'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            $book->authors()->sync($this->formatAuthorSync($validated['author_ids'] ?? []));

            AuditLog::record(
                'book.created',
                'books',
                $book->id,
                null,
                $book->only(['title', 'isbn', 'call_number', 'material_type', 'category_id'])
            );

            if ($hasInitialCopy) {
                $copy = BookCopy::query()->create([
                    'book_id' => $book->id,
                    'accession_number' => trim($validated['initial_accession_number']),
                    'barcode' => isset($validated['initial_barcode']) ? trim($validated['initial_barcode']) : null,
                    'shelf_location' => $validated['initial_shelf_location'] ?? null,
                    'acquisition_date' => $validated['initial_acquisition_date'] ?? null,
                    'source' => $validated['initial_source'] ?? null,
                    'cost' => $validated['initial_cost'] ?? null,
                    'condition' => $validated['initial_condition'] ?? 'good',
                    'status' => 'available',
                ]);

                AuditLog::record(
                    'copy.created',
                    'book_copies',
                    $copy->id,
                    null,
                    $copy->only(['book_id', 'accession_number', 'barcode', 'status', 'condition'])
                );
            }

            return $book;
        });

        $message = $hasInitialCopy
            ? "Book \"{$book->title}\" and its initial copy were added."
            : "Book \"{$book->title}\" added. You can now add accession copies below.";

        return redirect()
            ->route('books.show', $book)
            ->with('status', $message);
    }

    public function show(Request $request, Book $book): View
    {
        $archivedCopies = $request->boolean('archived_copies');

        $book->load([
            'category' => fn ($query) => $query->withTrashed(),
            'publisher' => fn ($query) => $query->withTrashed(),
            'authors' => fn ($query) => $query->withTrashed(),
        ])->loadCount(['copies', 'availableCopies']);

        $copies = $book->copies()
            ->when($archivedCopies, fn ($query) => $query->onlyTrashed())
            ->with([
                'activeLoanItem.loan.borrower' => fn ($query) => $query->withTrashed(),
                'lastLoanItem.loan.borrower' => fn ($query) => $query->withTrashed(),
            ])
            ->orderBy('accession_number')
            ->get();

        return view('books.show', [
            'book' => $book,
            'copies' => $copies,
            'archivedCopies' => $archivedCopies,
            'materialTypes' => self::MATERIAL_TYPES,
            'sources' => BookCopyController::SOURCES,
            'conditions' => BookCopyController::CONDITIONS,
            'editableStatuses' => BookCopyController::EDITABLE_STATUSES,
        ]);
    }

    public function edit(Book $book): View
    {
        $book->load('authors');

        return view('books.edit', [
            'book' => $book,
            'selectedAuthorIds' => $book->authors->pluck('id')->all(),
            'categories' => Category::query()->orderBy('name')->get(),
            'publishers' => Publisher::query()->orderBy('name')->get(),
            'authors' => Author::query()->orderBy('full_name')->get(),
            'materialTypes' => self::MATERIAL_TYPES,
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate($this->bookRules(false), $this->bookMessages());

        DB::transaction(function () use ($book, $validated) {
            $old = $book->only(['title', 'isbn', 'call_number', 'material_type', 'category_id', 'publisher_id']);

            $book->update([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'material_type' => $validated['material_type'],
                'isbn' => $validated['isbn'] ?? null,
                'call_number' => $validated['call_number'] ?? null,
                'edition' => $validated['edition'] ?? null,
                'copyright_year' => $validated['copyright_year'] ?? null,
                'publication_year' => $validated['publication_year'] ?? null,
                'subject_keywords' => $validated['subject_keywords'] ?? null,
                'category_id' => $validated['category_id'],
                'publisher_id' => $validated['publisher_id'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            $book->authors()->sync($this->formatAuthorSync($validated['author_ids'] ?? []));

            AuditLog::record(
                'book.updated',
                'books',
                $book->id,
                $old,
                $book->only(['title', 'isbn', 'call_number', 'material_type', 'category_id', 'publisher_id'])
            );
        });

        return redirect()
            ->route('books.show', $book)
            ->with('status', "Book \"{$book->title}\" updated.");
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->copies()->exists()) {
            return back()->with('error', "Cannot archive \"{$book->title}\" while active accession copies still exist. Archive its copies first.");
        }

        $book->delete();
        AuditLog::record('book.archived', 'books', $book->id);

        return redirect()
            ->route('books.index')
            ->with('status', "Book \"{$book->title}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $book = Book::onlyTrashed()->findOrFail($id);
        $book->restore();

        AuditLog::record('book.restored', 'books', $book->id);

        return redirect()
            ->route('books.index', ['archived' => 1])
            ->with('status', "Book \"{$book->title}\" restored.");
    }

    private function bookRules(bool $withInitialCopy): array
    {
        $maxYear = (int) date('Y') + 1;

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'material_type' => ['required', Rule::in(array_keys(self::MATERIAL_TYPES))],
            'isbn' => ['nullable', 'string', 'max:30'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'edition' => ['nullable', 'string', 'max:50'],
            'copyright_year' => ['nullable', 'integer', 'min:1000', "max:{$maxYear}"],
            'publication_year' => ['nullable', 'integer', 'min:1000', "max:{$maxYear}"],
            'subject_keywords' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'publisher_id' => ['nullable', Rule::exists('publishers', 'id')->whereNull('deleted_at')],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['integer', Rule::exists('authors', 'id')->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:3000'],
        ];

        if ($withInitialCopy) {
            $rules = array_merge($rules, [
                'initial_accession_number' => ['required', 'string', 'max:100', Rule::unique('book_copies', 'accession_number')],
                'initial_barcode' => ['nullable', 'string', 'max:100', Rule::unique('book_copies', 'barcode')],
                'initial_shelf_location' => ['nullable', 'string', 'max:100'],
                'initial_acquisition_date' => ['nullable', 'date'],
                'initial_source' => ['nullable', Rule::in(array_keys(BookCopyController::SOURCES))],
                'initial_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
                'initial_condition' => ['nullable', Rule::in(array_keys(BookCopyController::CONDITIONS))],
            ]);
        }

        return $rules;
    }

    private function bookMessages(): array
    {
        return [
            'initial_accession_number.unique' => 'That accession number already exists (check Archived copies if it is hidden).',
            'initial_barcode.unique' => 'That barcode is already assigned to another copy.',
        ];
    }

    private function formatAuthorSync(array $authorIds): array
    {
        $sync = [];

        foreach (array_values(array_unique($authorIds)) as $index => $authorId) {
            $sync[(int) $authorId] = ['sort_order' => $index + 1];
        }

        return $sync;
    }
}