<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublisherController extends Controller
{
    public function index(Request $request): View
    {
        $search = (string) $request->query('q', '');
        $archived = $request->boolean('archived');

        $publishers = Publisher::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('books')
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('name', 'like', $like)
                        ->orWhere('city', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('publishers.index', compact('publishers', 'search', 'archived'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('publishers', 'name')],
            'city' => ['nullable', 'string', 'max:100'],
        ], [
            'name.unique' => 'That publisher name is already in use (check Archived records if it is hidden).',
        ]);

        $publisher = Publisher::query()->create($validated);

        AuditLog::record(
            'publisher.created',
            'publishers',
            $publisher->id,
            null,
            $publisher->only(['name', 'city'])
        );

        return redirect()
            ->route('publishers.index')
            ->with('status', "Publisher \"{$publisher->name}\" added.");
    }

   public function edit(Publisher $publisher): View
    {
        return view('layouts.lookup-edit', [
            'title' => 'Edit Publisher',
            'heading' => 'Edit Publisher',
            'backLabel' => 'Back to Publishers',
            'backRoute' => route('publishers.index'),
            'action' => route('publishers.update', $publisher),
            'fields' => [
                [
                    'name' => 'name',
                    'label' => 'Publisher Name',
                    'value' => $publisher->name,
                    'required' => true,
                ],
                [
                    'name' => 'city',
                    'label' => 'City',
                    'value' => $publisher->city,
                ],
            ],
        ]);
    }

    public function update(Request $request, Publisher $publisher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('publishers', 'name')->ignore($publisher->id)],
            'city' => ['nullable', 'string', 'max:100'],
        ], [
            'name.unique' => 'That publisher name is already in use (check Archived records if it is hidden).',
        ]);

        $old = $publisher->only(['name', 'city']);
        $publisher->update($validated);

        AuditLog::record(
            'publisher.updated',
            'publishers',
            $publisher->id,
            $old,
            $publisher->only(['name', 'city'])
        );

        return redirect()
            ->route('publishers.index')
            ->with('status', "Publisher \"{$publisher->name}\" updated.");
    }

    public function destroy(Publisher $publisher): RedirectResponse
    {
        if ($publisher->books()->exists()) {
            return back()->with('error', "Cannot archive \"{$publisher->name}\" while active books are linked to it.");
        }

        $publisher->delete();
        AuditLog::record('publisher.archived', 'publishers', $publisher->id);

        return redirect()
            ->route('publishers.index')
            ->with('status', "Publisher \"{$publisher->name}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $publisher = Publisher::onlyTrashed()->findOrFail($id);
        $publisher->restore();

        AuditLog::record('publisher.restored', 'publishers', $publisher->id);

        return redirect()
            ->route('publishers.index', ['archived' => 1])
            ->with('status', "Publisher \"{$publisher->name}\" restored.");
    }
}