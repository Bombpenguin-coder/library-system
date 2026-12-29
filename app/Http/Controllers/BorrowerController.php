<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Borrower;
use App\Models\BorrowerType;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BorrowerController extends Controller
{
    public const STATUSES = [
        'active' => 'Active / Eligible',
        'suspended' => 'Suspended',
        'inactive' => 'Inactive',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $typeId = $request->query('borrower_type_id');
        $status = (string) $request->query('status', '');
        $archived = $request->boolean('archived');

        $borrowers = Borrower::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->with(['borrowerType', 'department', 'gradeLevel', 'section'])
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('borrower_number', 'like', $like)
                        ->orWhere('sgk_reference', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('contact_number', 'like', $like);
                });
            })
            ->when($typeId, fn ($query) => $query->where('borrower_type_id', $typeId))
            ->when($status !== '' && array_key_exists($status, self::STATUSES),
                fn ($query) => $query->where('status', $status))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        $borrowerTypes = BorrowerType::query()->orderBy('name')->get();
        $statuses = self::STATUSES;

        $counts = [
            'total' => Borrower::query()->count(),
            'students' => Borrower::query()->whereHas('borrowerType', fn ($q) => $q->where('name', 'Student'))->count(),
            'teachers' => Borrower::query()->whereHas('borrowerType', fn ($q) => $q->where('name', 'Teacher'))->count(),
            'restricted' => Borrower::query()->whereIn('status', ['suspended', 'inactive'])->count(),
        ];

        return view('borrowers.index', compact(
            'borrowers',
            'borrowerTypes',
            'statuses',
            'search',
            'typeId',
            'status',
            'archived',
            'counts'
        ));
    }

    public function create(): View
    {
        return view('borrowers.form', [
            'borrower' => null,
            'borrowerTypes' => BorrowerType::query()->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'gradeLevels' => GradeLevel::query()->orderBy('name')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $borrower = Borrower::query()->create($validated);

        AuditLog::record(
            'borrower.created',
            'borrowers',
            $borrower->id,
            null,
            $borrower->only(['borrower_number', 'first_name', 'last_name', 'borrower_type_id', 'status'])
        );

        return redirect()
            ->route('borrowers.index')
            ->with('status', "Borrower \"{$borrower->full_name}\" added.");
    }

    public function edit(Borrower $borrower): View
    {
        return view('borrowers.form', [
            'borrower' => $borrower,
            'borrowerTypes' => BorrowerType::query()->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'gradeLevels' => GradeLevel::query()->orderBy('name')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, Borrower $borrower): RedirectResponse
    {
        $validated = $request->validate($this->rules($borrower));

        $old = $borrower->only(['borrower_number', 'first_name', 'last_name', 'borrower_type_id', 'status']);
        $borrower->update($validated);

        AuditLog::record(
            'borrower.updated',
            'borrowers',
            $borrower->id,
            $old,
            $borrower->only(['borrower_number', 'first_name', 'last_name', 'borrower_type_id', 'status'])
        );

        return redirect()
            ->route('borrowers.index')
            ->with('status', "Borrower \"{$borrower->full_name}\" updated.");
    }

    public function destroy(Borrower $borrower): RedirectResponse
    {
        $borrower->delete();
        AuditLog::record('borrower.archived', 'borrowers', $borrower->id);

        return redirect()
            ->route('borrowers.index')
            ->with('status', "Borrower \"{$borrower->full_name}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $borrower = Borrower::onlyTrashed()->findOrFail($id);
        $borrower->restore();
        AuditLog::record('borrower.restored', 'borrowers', $borrower->id);

        return redirect()
            ->route('borrowers.index', ['archived' => 1])
            ->with('status', "Borrower \"{$borrower->full_name}\" restored.");
    }

    private function rules(?Borrower $borrower = null): array
    {
        return [
            'borrower_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('borrowers', 'borrower_number')->ignore($borrower?->id),
            ],
            'sgk_reference' => ['nullable', 'string', 'max:100'],
            'borrower_type_id' => ['required', Rule::exists('borrower_types', 'id')->whereNull('deleted_at')],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'grade_level_id' => ['nullable', Rule::exists('grade_levels', 'id')->whereNull('deleted_at')],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->whereNull('deleted_at')],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ];
    }
}