<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseInvoiceItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(): View
    {
        $items = Item::with('category')->withCount('invoiceItems')->latest()->get();
        $categories = Category::orderBy('name')->get();

        return view('items', compact('items', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        Item::create($data);

        return back()->with('success', 'تم إضافة الصنف بنجاح');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $item->update($this->validated($request));

        return back()->with('success', 'تم تعديل الصنف بنجاح');
    }

    public function prices(Item $item): JsonResponse
    {
        $rows = PurchaseInvoiceItem::query()
            ->where('item_id', $item->id)
            ->with(['invoice.supplier', 'invoice.project'])
            ->get()
            ->filter(fn ($row) => $row->invoice)
            ->sortByDesc(fn ($row) => optional($row->invoice->invoice_date)->timestamp ?? 0)
            ->values()
            ->map(fn ($row) => [
                'date' => $row->invoice->invoice_date->format('Y-m-d'),
                'invoice' => $row->invoice->number,
                'invoice_id' => $row->invoice->id,
                'supplier' => $row->invoice->supplier->name ?? '—',
                'project' => $row->invoice->project->name ?? '—',
                'qty' => (float) $row->quantity,
                'unit_cost' => (float) $row->unit_cost,
                'profit_percent' => (float) $row->profit_percent,
            ]);

        return response()->json([
            'item' => $item->name,
            'prices' => $rows,
        ]);
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->invoiceItems()->exists()) {
            return back()->with('error', 'لا يمكن حذف صنف مستخدم في فواتير.');
        }

        $item->delete();

        return back()->with('success', 'تم حذف الصنف بنجاح');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:50'],
            'default_profit_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ], [
            'name.required' => 'اسم الصنف مطلوب.',
            'category_id.required' => 'الفئة مطلوبة.',
            'unit.required' => 'وحدة القياس مطلوبة.',
        ]);
    }
}
