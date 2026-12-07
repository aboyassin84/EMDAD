<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $suppliers = Supplier::with(['category', 'creator'])->withCount(['invoices', 'invoiceItems', 'returns'])->latest()->get();
        $categories = Category::orderBy('name')->get();

        return view('suppliers', compact('suppliers', 'categories'));
    }

    public function duplicates(Request $request): JsonResponse
    {
        $ignore = $request->filled('ignore') ? $request->integer('ignore') : null;
        $warnings = Supplier::duplicateWarnings(
            $request->input('phone'),
            $request->input('account_number'),
            $ignore
        );

        $byField = collect($warnings)->keyBy('field');

        return response()->json([
            'phone' => $byField->get('phone'),
            'account' => $byField->get('account'),
            'messages' => collect($warnings)->pluck('message')->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $redirect = $this->saved($data, null, 'تم إضافة المورد بنجاح');
        $data['created_by'] = auth()->id();
        Supplier::create($data);

        return $redirect;
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validated($request, $supplier->id);
        $redirect = $this->saved($data, $supplier->id, 'تم تعديل المورد بنجاح');
        $supplier->update($data);

        return $redirect;
    }

    public function purchases(Supplier $supplier): JsonResponse
    {
        $lines = PurchaseInvoiceItem::query()
            ->where(function ($query) use ($supplier) {
                $query->where('supplier_id', $supplier->id)
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('supplier_id', $supplier->id));
            })
            ->with('item')
            ->get();

        $items = $lines->groupBy('item_id')->map(function ($group) {
            $item = $group->first()->item;

            return [
                'item_id' => $item?->id,
                'name' => $item?->name ?? '—',
                'qty' => round((float) $group->sum('quantity'), 3),
                'cost' => round((float) $group->sum('line_cost'), 3),
                'after' => round((float) $group->sum('line_after_profit'), 3),
                'invoices' => $group->count(),
            ];
        })->values();

        return response()->json([
            'supplier' => $supplier->name,
            'items' => $items,
            'qty' => round((float) $items->sum('qty'), 3),
            'cost' => round((float) $items->sum('cost'), 3),
            'after' => round((float) $items->sum('after'), 3),
        ]);
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->invoices()->exists() || $supplier->invoiceItems()->exists() || $supplier->claimLines()->exists()) {
            return back()->with('error', 'لا يمكن حذف مورد مرتبط بفواتير أو مطالبات.');
        }

        $supplier->delete();

        return back()->with('success', 'تم حذف المورد بنجاح');
    }

    private function saved(array $data, ?int $ignore, string $success): RedirectResponse
    {
        $messages = collect(Supplier::duplicateWarnings(
            $data['phone'] ?? null,
            $data['account_number'] ?? null,
            $ignore
        ))->pluck('message');

        $redirect = back()->with('success', $success);
        if ($messages->isNotEmpty()) {
            $redirect->with('warning', $messages->implode(' — '));
        }

        return $redirect;
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:suppliers,name'.($ignore ? ','.$ignore : '')],
            'category_id' => ['required', 'exists:categories,id'],
            'beneficiary_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'referred_by' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'اسم المورد مطلوب.',
            'name.unique' => 'اسم المورد مستخدم بالفعل.',
            'category_id.required' => 'فئة المورد مطلوبة.',
        ]);
    }
}
