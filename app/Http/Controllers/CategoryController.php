<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories', ['items' => Category::withCount('polls')->orderBy('title')->get()]);
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return back()->with('success', 'Категория создана');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return back()->with('success', 'Категория обновлена');
    }

    public function destroy(Category $category)
    {
        return DB::transaction(function () use ($category) {
            $locked = Category::lockForUpdate()->findOrFail($category->id);
            if ($count = $locked->polls()->withTrashed()->count()) {
                return back()->withErrors(['title' => "Нельзя удалить категорию. В ней опросов с учётом удалённых — $count."]);
            }
            $locked->delete();

            return back()->with('success', 'Категория удалена');
        });
    }
}
