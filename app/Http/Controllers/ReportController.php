<?php

namespace App\Http\Controllers;

use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = [
        'borrowing' => 'Borrowing Reports',
        'returning' => 'Returning Reports',
        'inventory' => 'Inventory Reports',
        'available-books' => 'Available Books Reports',
        'overdue-books' => 'Overdue Books Reports',
        'borrowers' => 'Borrower Reports',
        'fine-collections' => 'Fine Collection Reports',
        'acquisitions' => 'Acquisition Reports',
    ];

    public function index(Request $request): View|StreamedResponse
    {
        $type = $request->query('type', 'borrowing');
        if (! array_key_exists($type, self::REPORTS)) {
            $type = 'borrowing';
        }

        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $export = $request->query('export');

        $data = $this->buildReportData($type, $dateFrom, $dateTo);

        if ($export === 'csv') {
            return $this->exportCsv($type, $data['headers'], $data['rows']);
        }

        $schoolName = Setting::getValue('school_name', 'Library Management System');
        $schoolAddress = Setting::getValue('school_address', '');
        $schoolYear = Setting::getValue('school_year', '');

        return view('reports.index', [
            'reports' => self::REPORTS,
            'activeType' => $type,
            'activeLabel' => self::REPORTS[$type],
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'schoolName' => $schoolName,
            'schoolAddress' => $schoolAddress,
            'schoolYear' => $schoolYear,
            'headers' => $data['headers'],
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'moduleNotice' => $data['notice'],
        ]);
    }

    private function buildReportData(string $type, ?string $dateFrom, ?string $dateTo): array
    {
        return match ($type) {
            'returning' => $this->returningReport($dateFrom, $dateTo),
            'inventory' => $this->inventoryReport(),
            'available-books' => $this->availableBooksReport(),
            'overdue-books' => $this->overdueBooksReport(),
            'borrowers' => $this->borrowersReport(),
            'fine-collections' => $this->fineCollectionsReport($dateFrom, $dateTo),
            'acquisitions' => $this->acquisitionsReport($dateFrom, $dateTo),
            default => $this->borrowingReport($dateFrom, $dateTo),
        };
    }

    private function borrowingReport(?string $dateFrom, ?string $dateTo): array
    {
        $query = Loan::with(['borrower', 'items.bookCopy.book'])->latest('created_at');

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $loans = $query->limit(250)->get();
        $rows = [];

        foreach ($loans as $loan) {
            $titles = $loan->items
                ->map(fn ($item) => $item->bookCopy?->book?->title)
                ->filter()
                ->unique()
                ->implode(', ');

            $rows[] = [
                '#' . $loan->id,
                $loan->borrower?->full_name ?? $loan->borrower?->name ?? '—',
                $titles ?: '—',
                $loan->created_at?->format('Y-m-d') ?? '—',
                ucfirst((string) ($loan->status ?? 'active')),
            ];
        }

        return [
            'headers' => ['Loan ID', 'Borrower', 'Books', 'Borrowed Date', 'Status'],
            'rows' => $rows,
            'summary' => ['Total Loans' => count($rows)],
            'notice' => null,
        ];
    }

    private function returningReport(?string $dateFrom, ?string $dateTo): array
    {
        $query = LoanItem::with(['loan.borrower', 'bookCopy.book'])
            ->whereNotNull('returned_at')
            ->latest('returned_at');

        if ($dateFrom) {
            $query->whereDate('returned_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('returned_at', '<=', $dateTo);
        }

        $items = $query->limit(250)->get();
        $rows = [];

        foreach ($items as $item) {
            $rows[] = [
                $item->bookCopy?->accession_number ?? ('Copy #' . $item->book_copy_id),
                $item->bookCopy?->book?->title ?? '—',
                $item->loan?->borrower?->full_name ?? $item->loan?->borrower?->name ?? '—',
                $item->returned_at?->format('Y-m-d') ?? '—',
            ];
        }

        return [
            'headers' => ['Accession No.', 'Book Title', 'Borrower', 'Returned Date'],
            'rows' => $rows,
            'summary' => ['Returned Items' => count($rows)],
            'notice' => null,
        ];
    }

    private function inventoryReport(): array
    {
        $copies = BookCopy::with('book')->orderBy('accession_number')->limit(300)->get();
        $rows = [];

        foreach ($copies as $copy) {
            $rows[] = [
                $copy->accession_number ?? ('#' . $copy->id),
                $copy->book?->title ?? '—',
                ucfirst((string) ($copy->status ?? 'unknown')),
                $copy->condition ?? '—',
            ];
        }

        return [
            'headers' => ['Accession No.', 'Book Title', 'Status', 'Condition'],
            'rows' => $rows,
            'summary' => ['Total Copies' => BookCopy::count()],
            'notice' => null,
        ];
    }

    private function availableBooksReport(): array
    {
        $query = BookCopy::with('book');
        if (Schema::hasColumn('book_copies', 'status')) {
            $query->where('status', 'available');
        }

        $copies = $query->orderBy('accession_number')->limit(300)->get();
        $rows = [];

        foreach ($copies as $copy) {
            $rows[] = [
                $copy->accession_number ?? ('#' . $copy->id),
                $copy->book?->title ?? '—',
                $copy->book?->isbn ?? '—',
                ucfirst((string) ($copy->status ?? 'available')),
            ];
        }

        return [
            'headers' => ['Accession No.', 'Book Title', 'ISBN', 'Status'],
            'rows' => $rows,
            'summary' => ['Available Copies' => count($rows)],
            'notice' => null,
        ];
    }

    private function overdueBooksReport(): array
    {
        $query = LoanItem::with(['loan.borrower', 'bookCopy.book'])
            ->whereNull('returned_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date');

        $items = $query->limit(250)->get();
        $rows = [];

        foreach ($items as $item) {
            $due = $item->due_date ? \Carbon\Carbon::parse($item->due_date) : null;
            $daysLate = $due ? max(0, $due->diffInDays(now())) : 0;

            $rows[] = [
                $item->bookCopy?->accession_number ?? ('#' . $item->book_copy_id),
                $item->bookCopy?->book?->title ?? '—',
                $item->loan?->borrower?->full_name ?? $item->loan?->borrower?->name ?? '—',
                $due?->format('Y-m-d') ?? '—',
                $daysLate . ' days',
            ];
        }

        return [
            'headers' => ['Accession No.', 'Book Title', 'Borrower', 'Due Date', 'Overdue'],
            'rows' => $rows,
            'summary' => ['Overdue Items' => count($rows)],
            'notice' => null,
        ];
    }

    private function borrowersReport(): array
    {
        $borrowers = Borrower::orderBy('id')->limit(300)->get();
        $rows = [];

        foreach ($borrowers as $b) {
            $rows[] = [
                $b->borrower_number ?? ('#' . $b->id),
                $b->full_name ?? $b->name ?? '—',
                $b->contact_number ?? $b->phone ?? '—',
                ucfirst((string) ($b->status ?? 'active')),
            ];
        }

        return [
            'headers' => ['Borrower No.', 'Name', 'Contact', 'Status'],
            'rows' => $rows,
            'summary' => ['Total Borrowers' => Borrower::count()],
            'notice' => null,
        ];
    }

    private function fineCollectionsReport(?string $dateFrom, ?string $dateTo): array
    {
        $query = Fine::with('loan.borrower')->latest('created_at');

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $fines = $query->limit(250)->get();
        $totalAmount = 0;
        $rows = [];

        foreach ($fines as $fine) {
            $amount = (float) ($fine->amount ?? 0);
            $totalAmount += $amount;

            $rows[] = [
                '#' . $fine->id,
                $fine->loan?->borrower?->full_name ?? $fine->loan?->borrower?->name ?? '—',
                '₱' . number_format($amount, 2),
                ucfirst((string) ($fine->status ?? 'unpaid')),
                $fine->created_at?->format('Y-m-d') ?? '—',
            ];
        }

        return [
            'headers' => ['Fine ID', 'Borrower', 'Amount', 'Status', 'Date'],
            'rows' => $rows,
            'summary' => [
                'Records' => count($rows),
                'Total Assessed' => '₱' . number_format($totalAmount, 2),
            ],
            'notice' => null,
        ];
    }

    private function acquisitionsReport(?string $dateFrom, ?string $dateTo): array
    {
        if (! Schema::hasTable('acquisitions')) {
            return [
                'headers' => ['Reference', 'Supplier', 'Book', 'Date', 'Total'],
                'rows' => [],
                'summary' => ['Records' => 0],
                'notice' => 'Acquisitions module is not migrated yet. Build Suppliers & Acquisitions next to populate this report.',
            ];
        }

        return [
            'headers' => ['Reference', 'Supplier', 'Book', 'Date', 'Total'],
            'rows' => [],
            'summary' => ['Records' => 0],
            'notice' => null,
        ];
    }

    private function exportCsv(string $type, array $headers, array $rows): StreamedResponse
    {
        $filename = "aalms-{$type}-report-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}