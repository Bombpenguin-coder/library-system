<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public const RETURN_CONDITIONS = [
        'good' => 'Good',
        'worn' => 'Worn',
        'damaged' => 'Damaged',
        'lost' => 'Lost',
    ];

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'gcash' => 'GCash',
        'bank_transfer' => 'Bank Transfer',
        'other' => 'Other',
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'active'); // active | overdue | returned | fines
        $search = trim((string) $request->query('q', ''));

        $loans = Loan::query()
            ->with([
                'borrower' => fn ($q) => $q->withTrashed(),
                'borrower.borrowerType',
                'processedBy',
                'items.bookCopy' => fn ($q) => $q->withTrashed(),
                'items.bookCopy.book' => fn ($q) => $q->withTrashed(),
                'items.fines.payments',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where(function ($sub) use ($like) {
                    $sub->where('transaction_code', 'like', $like)
                        ->orWhereHas('borrower', function ($b) use ($like) {
                            $b->where('borrower_number', 'like', $like)
                                ->orWhere('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like);
                        })
                        ->orWhereHas('items.bookCopy', function ($c) use ($like) {
                            $c->where('accession_number', 'like', $like)
                                ->orWhereHas('book', fn ($bk) => $bk->where('title', 'like', $like));
                        });
                });
            })
            ->when($tab === 'active', fn ($q) => $q->whereHas('items', fn ($i) => $i->active()))
            ->when($tab === 'overdue', fn ($q) => $q->whereHas('items', fn ($i) => $i->overdue()))
            ->when($tab === 'returned', fn ($q) => $q->whereDoesntHave('items', fn ($i) => $i->active()))
            ->latest('borrowed_at')
            ->paginate(15)
            ->withQueryString();

        $fines = Fine::query()
            ->with([
                'borrower' => fn ($q) => $q->withTrashed(),
                'loanItem.bookCopy.book',
                'loanItem.loan',
                'payments',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $like = "%{$search}%";
                $q->whereHas('borrower', function ($b) use ($like) {
                    $b->where('borrower_number', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like);
                });
            })
            ->whereIn('status', ['unpaid', 'partial'])
            ->latest()
            ->paginate(15, ['*'], 'fines_page')
            ->withQueryString();

        $summary = [
            'active_items' => LoanItem::query()->active()->count(),
            'overdue_items' => LoanItem::query()->overdue()->count(),
            'returned_today' => LoanItem::query()->whereDate('returned_at', today())->count(),
            'unpaid_fines' => Fine::query()->whereIn('status', ['unpaid', 'partial'])->sum('amount'),
        ];

        return view('transactions.index', compact('loans', 'fines', 'tab', 'search', 'summary'));
    }

    public function create(): View
    {
        $borrowers = Borrower::query()
            ->with('borrowerType')
            ->withCount(['loanItems as active_loans_count' => fn ($q) => $q->active()])
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $availableCopies = BookCopy::query()
            ->with(['book' => fn ($q) => $q->withTrashed()])
            ->where('status', 'available')
            ->orderBy('accession_number')
            ->get();

        $defaultDays = (int) Setting::getValue('default_loan_days', 7);

        return view('transactions.create', compact('borrowers', 'availableCopies', 'defaultDays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'borrower_id' => ['required', Rule::exists('borrowers', 'id')->whereNull('deleted_at')],
            'book_copy_ids' => ['required', 'array', 'min:1'],
            'book_copy_ids.*' => ['integer', Rule::exists('book_copies', 'id')->whereNull('deleted_at')],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $borrower = Borrower::query()->with('borrowerType')->findOrFail($validated['borrower_id']);

        if ($borrower->status !== 'active') {
            return back()->with('error', "Borrower \"{$borrower->full_name}\" is not active/eligible to borrow.")->withInput();
        }

        $hasUnpaidFines = Fine::query()
            ->where('borrower_id', $borrower->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->exists();

        if ($hasUnpaidFines && Setting::getBool('block_borrow_on_unpaid_fines', true)) {
            return back()->with('error', "Borrower \"{$borrower->full_name}\" has unpaid fines and cannot borrow new books.")->withInput();
        }

        $copyIds = array_values(array_unique(array_map('intval', $validated['book_copy_ids'])));
        $activeCount = LoanItem::query()
            ->whereHas('loan', fn ($q) => $q->where('borrower_id', $borrower->id))
            ->active()
            ->count();

        $maxBooks = (int) ($borrower->borrowerType?->max_books ?? Setting::getValue('max_books_per_borrower', 3));

        if ($activeCount + count($copyIds) > $maxBooks) {
            return back()
                ->with('error', "Borrow limit exceeded ({$activeCount} active + " . count($copyIds) . " requested > {$maxBooks} max).")
                ->withInput();
        }

        $loanDays = (int) ($borrower->borrowerType?->loan_days ?? Setting::getValue('default_loan_days', 7));
        $dueDate = isset($validated['due_date'])
            ? Carbon::parse($validated['due_date'])->toDateString()
            : now()->addDays($loanDays)->toDateString();

        try {
            $loan = DB::transaction(function () use ($request, $borrower, $copyIds, $dueDate, $validated) {
                $loan = Loan::query()->create([
                    'transaction_code' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
                    'borrower_id' => $borrower->id,
                    'processed_by' => $request->user()?->id ?? auth()->id(),
                    'borrowed_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($copyIds as $copyId) {
                    $copy = BookCopy::query()->lockForUpdate()->findOrFail($copyId);

                    if ($copy->status !== 'available') {
                        throw new \RuntimeException("Copy {$copy->accession_number} is no longer available.");
                    }

                    LoanItem::query()->create([
                        'loan_id' => $loan->id,
                        'book_copy_id' => $copy->id,
                        'original_due_date' => $dueDate,
                        'due_date' => $dueDate,
                        'renewal_count' => 0,
                        'status' => 'borrowed',
                    ]);

                    $copy->update(['status' => 'borrowed']);
                }

                AuditLog::record('loan.created', 'loans', $loan->id, null, [
                    'transaction_code' => $loan->transaction_code,
                    'borrower_id' => $borrower->id,
                    'copy_ids' => $copyIds,
                    'due_date' => $dueDate,
                ]);

                return $loan;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()
            ->route('transactions.show', $loan)
            ->with('status', "Borrowing transaction {$loan->transaction_code} recorded.");
    }

    public function show(Loan $loan): View
    {
        $loan->load([
            'borrower' => fn ($q) => $q->withTrashed(),
            'borrower.borrowerType',
            'processedBy',
            'items.bookCopy' => fn ($q) => $q->withTrashed(),
            'items.bookCopy.book' => fn ($q) => $q->withTrashed(),
            'items.receivedBy',
            'items.fines.payments',
        ]);

        $returnConditions = self::RETURN_CONDITIONS;
        $paymentMethods = self::PAYMENT_METHODS;

        return view('transactions.show', compact('loan', 'returnConditions', 'paymentMethods'));
    }

    public function returnItem(Request $request, LoanItem $loanItem): RedirectResponse
    {
        if ($loanItem->returned_at !== null || $loanItem->status !== 'borrowed') {
            return back()->with('error', 'This book copy has already been returned.');
        }

        $validated = $request->validate([
            'return_condition' => ['required', Rule::in(array_keys(self::RETURN_CONDITIONS))],
            'damage_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $loanItem, $validated) {
            $loanItem->loadMissing(['loan.borrower.borrowerType', 'bookCopy']);

            $returnedAt = now();
            $condition = $validated['return_condition'];

            $loanItem->update([
                'returned_at' => $returnedAt,
                'received_by' => $request->user()?->id ?? auth()->id(),
                'return_condition' => $condition,
                'damage_notes' => $validated['damage_notes'] ?? null,
                'status' => $condition === 'lost' ? 'lost' : 'returned',
            ]);

            $copyStatus = match ($condition) {
                'lost' => 'lost',
                'damaged' => 'damaged',
                'worn' => 'for_repair',
                default => 'available',
            };

            $loanItem->bookCopy?->update([
                'status' => $copyStatus,
                'condition' => $condition === 'lost' ? $loanItem->bookCopy->condition : $condition,
            ]);

            $dueStart = Carbon::parse($loanItem->due_date)->startOfDay();
            $daysOverdue = $dueStart->lt(today()) ? (int) $dueStart->diffInDays(today()) : 0;
            $dailyRate = (float) ($loanItem->loan?->borrower?->borrowerType?->daily_fine_rate
                ?? Setting::getValue('daily_fine_rate', 5.00));

            if ($daysOverdue > 0 && $dailyRate > 0) {
                $fine = Fine::query()->create([
                    'loan_item_id' => $loanItem->id,
                    'borrower_id' => $loanItem->loan->borrower_id,
                    'reason' => 'overdue',
                    'amount' => round($daysOverdue * $dailyRate, 2),
                    'status' => 'unpaid',
                    'assessed_by' => $request->user()?->id ?? auth()->id(),
                    'remarks' => "{$daysOverdue} day(s) overdue @ {$dailyRate}/day",
                ]);

                AuditLog::record('fine.assessed', 'fines', $fine->id, null, $fine->toArray());
            }

            if ($condition === 'lost') {
                $replacementCost = (float) ($loanItem->bookCopy?->cost ?? Setting::getValue('lost_book_fee', 0));
                if ($replacementCost > 0) {
                    $lostFine = Fine::query()->create([
                        'loan_item_id' => $loanItem->id,
                        'borrower_id' => $loanItem->loan->borrower_id,
                        'reason' => 'lost',
                        'amount' => round($replacementCost, 2),
                        'status' => 'unpaid',
                        'assessed_by' => $request->user()?->id ?? auth()->id(),
                        'remarks' => $validated['damage_notes'] ?? 'Lost book replacement fee',
                    ]);

                    AuditLog::record('fine.assessed', 'fines', $lostFine->id, null, $lostFine->toArray());
                }
            }

            AuditLog::record('loan_item.returned', 'loan_items', $loanItem->id, null, [
                'condition' => $condition,
                'days_overdue' => $daysOverdue,
            ]);
        });

        return back()->with('status', 'Return processed and inventory updated.');
    }

    public function renewItem(Request $request, LoanItem $loanItem): RedirectResponse
    {
        if ($loanItem->returned_at !== null || $loanItem->status !== 'borrowed') {
            return back()->with('error', 'Only active borrowed copies can be renewed.');
        }

        if ($loanItem->is_overdue) {
            return back()->with('error', 'Overdue copies cannot be renewed; return them to assess fines.');
        }

        $loanItem->loadMissing('loan.borrower.borrowerType');
        $type = $loanItem->loan?->borrower?->borrowerType;

        if ($type && ! $type->allow_renewals) {
            return back()->with('error', 'Renewals are not allowed for this borrower type.');
        }

        $maxRenewals = (int) ($type?->max_renewals ?? Setting::getValue('max_renewals', 1));
        if ($loanItem->renewal_count >= $maxRenewals) {
            return back()->with('error', "Maximum renewals ({$maxRenewals}) reached for this item.");
        }

        $loanDays = (int) ($type?->loan_days ?? Setting::getValue('default_loan_days', 7));
        $newDueDate = Carbon::parse($loanItem->due_date)->addDays($loanDays)->toDateString();

        $oldDue = $loanItem->due_date?->toDateString();
        $loanItem->update([
            'due_date' => $newDueDate,
            'renewal_count' => $loanItem->renewal_count + 1,
        ]);

        AuditLog::record('loan_item.renewed', 'loan_items', $loanItem->id, [
            'due_date' => $oldDue,
        ], [
            'due_date' => $newDueDate,
            'renewal_count' => $loanItem->renewal_count,
        ]);

        return back()->with('status', "Renewed until {$newDueDate}.");
    }

    public function payFine(Request $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(array_keys(self::PAYMENT_METHODS))],
            'receipt_number' => ['nullable', 'string', 'max:100'],
        ]);

        if ($fine->status === 'paid' || $fine->status === 'waived') {
            return back()->with('error', 'This fine is already settled or waived.');
        }

        DB::transaction(function () use ($request, $fine, $validated) {
            $payment = FinePayment::query()->create([
                'fine_id' => $fine->id,
                'amount_paid' => round((float) $validated['amount_paid'], 2),
                'payment_method' => $validated['payment_method'],
                'receipt_number' => $validated['receipt_number'] ?? null,
                'received_by' => $request->user()?->id ?? auth()->id(),
                'paid_at' => now(),
            ]);

            $totalPaid = (float) $fine->payments()->sum('amount_paid');
            $newStatus = $totalPaid >= (float) $fine->amount ? 'paid' : 'partial';

            $fine->update(['status' => $newStatus]);

            AuditLog::record('fine.payment_recorded', 'fines', $fine->id, null, [
                'payment_id' => $payment->id,
                'amount_paid' => $payment->amount_paid,
                'status' => $newStatus,
            ]);
        });

        return back()->with('status', 'Fine payment recorded.');
    }

    public function waiveFine(Request $request, Fine $fine): RedirectResponse
    {
        $fine->update([
            'status' => 'waived',
            'waived_by' => $request->user()?->id ?? auth()->id(),
        ]);

        AuditLog::record('fine.waived', 'fines', $fine->id);

        return back()->with('status', 'Fine waived.');
    }
}