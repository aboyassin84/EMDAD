<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('items')->latest()->get();

        return view('categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        Category::create($data);

        return back()->with('success', 'تم إضافة الفئة بنجاح');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category->id));

        return back()->with('success', 'تم تعديل الفئة بنجاح');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'لا يمكن حذف فئة مرتبطة بأصناف.');
        }

        $category->delete();

        return back()->with('success', 'تم حذف الفئة بنجاح');
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'.($ignore ? ','.$ignore : '')],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'اسم الفئة مطلوب.',
            'name.unique' => 'اسم الفئة مستخدم بالفعل.',
        ]);
    }
}
