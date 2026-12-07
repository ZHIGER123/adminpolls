<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('polls')
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->safe()->only(['title']));

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->safe()->only(['title']));

        return redirect()->route('admin.categories.index')->with('success', 'Категория обновлена.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $pollCount = Poll::withTrashed()->where('category_id', $category->id)->count();

        if ($pollCount > 0) {
            return back()->withErrors([
                'category' => "Нельзя удалить категорию: в ней находится опросов — {$pollCount}.",
            ]);
        }

        try {
            $category->delete();
        } catch (QueryException) {
            $pollCount = Poll::withTrashed()->where('category_id', $category->id)->count();

            return back()->withErrors([
                'category' => "Нельзя удалить категорию: в ней находится опросов — {$pollCount}.",
            ]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Категория удалена.');
    }
}
