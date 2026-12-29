<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = (string) $request->query('q', '');
        $archived = $request->boolean('archived');

        $categories = Category::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('books')
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('name', 'like', $like)
                        ->orWhere('lc_class_prefix', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search', 'archived'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
            'lc_class_prefix' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.unique' => 'That category name is already in use (check Archived records if it is hidden).',
        ]);

        $category = Category::query()->create($validated);

        AuditLog::record(
            'category.created',
            'categories',
            $category->id,
            null,
            $category->only(['name', 'lc_class_prefix', 'description'])
        );

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$category->name}\" added.");
    }

    public function edit(Category $category): View
    {
        return view('layouts.lookup-edit', [
            'title' => 'Edit Category',
            'heading' => 'Edit Category',
            'backLabel' => 'Back to Categories',
            'backRoute' => route('categories.index'),
            'action' => route('categories.update', $category),
            'fields' => [
                [
                    'name' => 'name',
                    'label' => 'Category Name',
                    'value' => $category->name,
                    'required' => true,
                ],
                [
                    'name' => 'lc_class_prefix',
                    'label' => 'LC Class Prefix',
                    'value' => $category->lc_class_prefix,
                ],
                [
                    'name' => 'description',
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rows' => 3,
                    'value' => $category->description,
                ],
            ],
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'lc_class_prefix' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.unique' => 'That category name is already in use (check Archived records if it is hidden).',
        ]);

        $old = $category->only(['name', 'lc_class_prefix', 'description']);
        $category->update($validated);

        AuditLog::record(
            'category.updated',
            'categories',
            $category->id,
            $old,
            $category->only(['name', 'lc_class_prefix', 'description'])
        );

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$category->name}\" updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->books()->exists()) {
            return back()->with('error', "Cannot archive \"{$category->name}\" while active books are assigned to it.");
        }

        $category->delete();
        AuditLog::record('category.archived', 'categories', $category->id);

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$category->name}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $category->restore();

        AuditLog::record('category.restored', 'categories', $category->id);

        return redirect()
            ->route('categories.index', ['archived' => 1])
            ->with('status', "Category \"{$category->name}\" restored.");
    }
}