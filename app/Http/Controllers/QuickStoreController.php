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
            'category_id' => ['required', 'exists:categories,id'],
            'beneficiary_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'referred_by' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'اسم المورد مطلوب.',
            'name.unique' => 'المورد موجود مسبقاً.',
            'category_id.required' => 'فئة المورد مطلوبة.',
        ]);

        $warnings = collect(Supplier::duplicateWarnings(
            $data['phone'] ?? null,
            $data['account_number'] ?? null
        ))->pluck('message');

        $supplier = Supplier::create([
            ...$data,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'id' => $supplier->id,
            'text' => $supplier->name,
            'category_id' => $supplier->category_id,
            'beneficiary_name' => $supplier->beneficiary_name,
            'bank_name' => $supplier->bank_name,
            'account_number' => $supplier->account_number,
            'message' => 'تم إضافة المورد',
            'warnings' => $warnings->values(),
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
        ], [
            'name.required' => 'اسم الصنف مطلوب.',
            'category_id.required' => 'الفئة مطلوبة.',
        ]);

        $item = Item::create([
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => 'قطعة',
            'default_profit_percent' => 0,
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
