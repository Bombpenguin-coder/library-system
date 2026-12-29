<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function index(Request $request): View
    {
        $search = (string) $request->query('q', '');
        $archived = $request->boolean('archived');

        $authors = Author::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('books')
            ->when($search !== '', fn ($query) => $query->where('full_name', 'like', "%{$search}%"))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('authors.index', compact('authors', 'search', 'archived'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
        ]);

        $author = Author::query()->create($validated);

        AuditLog::record(
            'author.created',
            'authors',
            $author->id,
            null,
            $author->only(['full_name'])
        );

        return redirect()
            ->route('authors.index')
            ->with('status', "Author \"{$author->full_name}\" added.");
    }

   public function edit(Author $author): View
    {
        return view('layouts.lookup-edit', [
            'title' => 'Edit Author',
            'heading' => 'Edit Author',
            'backLabel' => 'Back to Authors',
            'backRoute' => route('authors.index'),
            'action' => route('authors.update', $author),
            'fields' => [
                [
                    'name' => 'full_name',
                    'label' => 'Full Name',
                    'value' => $author->full_name,
                    'required' => true,
                ],
            ],
        ]);
    }

    public function update(Request $request, Author $author): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
        ]);

        $old = $author->only(['full_name']);
        $author->update($validated);

        AuditLog::record(
            'author.updated',
            'authors',
            $author->id,
            $old,
            $author->only(['full_name'])
        );

        return redirect()
            ->route('authors.index')
            ->with('status', "Author \"{$author->full_name}\" updated.");
    }

    public function destroy(Author $author): RedirectResponse
    {
        if ($author->books()->exists()) {
            return back()->with('error', "Cannot archive \"{$author->full_name}\" while active books reference this author.");
        }

        $author->delete();
        AuditLog::record('author.archived', 'authors', $author->id);

        return redirect()
            ->route('authors.index')
            ->with('status', "Author \"{$author->full_name}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $author = Author::onlyTrashed()->findOrFail($id);
        $author->restore();

        AuditLog::record('author.restored', 'authors', $author->id);

        return redirect()
            ->route('authors.index', ['archived' => 1])
            ->with('status', "Author \"{$author->full_name}\" restored.");
    }
}