<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\LoanItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $totalCopies = BookCopy::query()->count();
        $availableCopies = BookCopy::query()->where('status', 'available')->count();
        $currentlyBorrowed = LoanItem::query()->active()->count();
        $issuedToday = LoanItem::query()
            ->whereHas('loan', fn ($query) => $query->whereDate('borrowed_at', today()))
            ->count();
        $overdueCount = LoanItem::query()->overdue()->count();

        $totalBorrowers = Borrower::query()->where('status', 'active')->count();
        $studentCount = Borrower::query()
            ->where('status', 'active')
            ->whereHas('borrowerType', fn ($query) => $query->where('name', 'Student'))
            ->count();
        $teacherCount = Borrower::query()
            ->where('status', 'active')
            ->whereHas('borrowerType', fn ($query) => $query->where('name', 'Teacher'))
            ->count();

        $searchQuery = trim((string) $request->query('q', ''));
        $searchResults = collect();

        if ($searchQuery !== '') {
            $like = "%{$searchQuery}%";

            $searchResults = Book::query()
                ->with(['authors', 'category'])
                ->withCount(['copies', 'availableCopies'])
                ->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('subtitle', 'like', $like)
                        ->orWhere('isbn', 'like', $like)
                        ->orWhere('call_number', 'like', $like)
                        ->orWhere('subject_keywords', 'like', $like)
                        ->orWhereHas('authors', fn ($authorQuery) => $authorQuery->where('full_name', 'like', $like))
                        ->orWhereHas('copies', fn ($copyQuery) => $copyQuery->where('accession_number', 'like', $like));
                })
                ->orderBy('title')
                ->limit(8)
                ->get();
        }

        $recentLoanItems = LoanItem::query()
            ->with([
                'loan.borrower' => fn ($query) => $query->withTrashed(),
                'bookCopy' => fn ($query) => $query->withTrashed(),
                'bookCopy.book' => fn ($query) => $query->withTrashed(),
            ])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $schoolName = Setting::getValue('school_name', "Army's Angels Integrated School Inc.");
        $schoolYear = Setting::getValue('school_year', '2026-2027');

        return view('dashboard.index', compact(
            'totalCopies',
            'availableCopies',
            'currentlyBorrowed',
            'issuedToday',
            'overdueCount',
            'totalBorrowers',
            'studentCount',
            'teacherCount',
            'searchQuery',
            'searchResults',
            'recentLoanItems',
            'schoolName',
            'schoolYear'
        ));
    }
}