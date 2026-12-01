<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickStoreController extends Controller
{
    public function supplier(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:suppliers,name'],
            'phone' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'اسم المورد مطلوب.',
            'name.unique' => 'المورد موجود مسبقاً.',
        ]);

        $supplier = Supplier::create([
            ...$data,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'id' => $supplier->id,
            'text' => $supplier->name,
            'message' => 'تم إضافة المورد',
        ]);
    }

    public function category(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
        ], [
            'name.required' => 'اسم الفئة مطلوب.',
            'name.unique' => 'الفئة موجودة مسبقاً.',
        ]);

        $category = Category::create([
            ...$data,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'id' => $category->id,
            'text' => $category->name,
            'message' => 'تم إضافة الفئة',
        ]);
    }

    public function item(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:50'],
            'default_profit_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
        ], [
            'name.required' => 'اسم الصنف مطلوب.',
            'category_id.required' => 'الفئة مطلوبة.',
        ]);

        $item = Item::create([
            ...$data,
            'created_by' => auth()->id(),
        ]);

        $item->load('category');

        return response()->json([
            'success' => true,
            'id' => $item->id,
            'text' => $item->name,
            'unit' => $item->unit,
            'default_profit_percent' => (float) $item->default_profit_percent,
            'category_id' => $item->category_id,
            'category_name' => $item->category?->name,
            'message' => 'تم إضافة الصنف',
        ]);
    }
}
