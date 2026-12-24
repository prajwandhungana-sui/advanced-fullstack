<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Show the categories with how many listings use each.
     */
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('listings')->orderBy('name')->get(),
        ]);
    }

    /**
     * Add a category.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        $name = $request->validated('name');
        Category::create(['name' => $name, 'slug' => $this->uniqueSlug($name)]);

        return redirect()->route('admin.categories.index')->with('status', "{$name} was added.");
    }

    /**
     * Show the form for renaming a category.
     */
    public function edit(Category $category): View
    {
        return view('admin.categories.edit', ['category' => $category]);
    }

    /**
     * Rename a category. The slug stays, because config/marketplace.php uses
     * it to find the category's extra fields.
     */
    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update(['name' => $request->validated('name')]);

        return redirect()->route('admin.categories.index')->with('status', "Renamed to {$category->name}.");
    }

    /**
     * Delete a category that no listing uses.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->listings()->exists()) {
            return redirect()->route('admin.categories.index')->with('error', "{$category->name} is in use and cannot be deleted.");
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', "{$category->name} was deleted.");
    }

    /**
     * A renamed category keeps its old slug, so a new name can clash with it.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;

        for ($number = 2; Category::where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
