<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Support\Period;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $query = PurchaseInvoice::with(['project', 'supplier'])->latest('invoice_date')->latest('id');

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $query->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);

        $invoices = $query->get();
        $projects = Project::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('invoices.index', compact('invoices', 'projects', 'suppliers', 'from', 'to'));
    }

    public function create(): View
    {
        return view('invoices.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $invoice = DB::transaction(function () use ($data, $request) {
            $invoice = PurchaseInvoice::create([
                'number' => PurchaseInvoice::nextNumber(),
                'invoice_date' => $data['invoice_date'],
                'project_id' => $data['project_id'],
                'supplier_id' => $data['supplier_id'],
                'notes' => $data['notes'] ?? null,
                'payment_status' => 'unpaid',
                'created_by' => auth()->id(),
            ]);

            $this->syncLines($invoice, $data['lines']);
            SecureUpload::storeMany($request->file('attachments'), 'invoices/'.$invoice->id, $invoice);

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'تم إصدار فاتورة الشراء '.$invoice->number);
    }

    public function show(PurchaseInvoice $invoice): View
    {
        $invoice->load(['project', 'supplier', 'items.item.category', 'attachments', 'creator']);

        return view('invoices.show', compact('invoice'));
    }

    public function edit(PurchaseInvoice $invoice): View|RedirectResponse
    {
        if ($invoice->isLocked()) {
            return redirect()->route('invoices.show', $invoice)->with('error', 'لا يمكن تعديل فاتورة مسددة.');
        }

        $invoice->load(['items.item', 'attachments']);

        return view('invoices.form', array_merge($this->formData(), compact('invoice')));
    }

    public function update(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        if ($invoice->isLocked()) {
            return back()->with('error', 'لا يمكن تعديل فاتورة مسددة.');
        }

        $data = $this->validated($request);

        DB::transaction(function () use ($invoice, $data, $request) {
            $invoice->update([
                'invoice_date' => $data['invoice_date'],
                'project_id' => $data['project_id'],
                'supplier_id' => $data['supplier_id'],
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice->items()->delete();
            $this->syncLines($invoice, $data['lines']);
            SecureUpload::storeMany($request->file('attachments'), 'invoices/'.$invoice->id, $invoice);
            $this->syncRelatedClaims($invoice);
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'تم تحديث الفاتورة.');
    }

    public function destroy(PurchaseInvoice $invoice): RedirectResponse
    {
        if ($invoice->isLocked() || $invoice->claimInvoices()->exists()) {
            return back()->with('error', 'لا يمكن حذف فاتورة مسددة أو مدرجة في مطالبة.');
        }

        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'تم حذف الفاتورة.');
    }

    public function print(PurchaseInvoice $invoice): View
    {
        $invoice->load(['project', 'supplier', 'items.item', 'creator']);

        return view('invoices.print', compact('invoice'));
    }

    public function destroyAttachment(PurchaseInvoice $invoice, Attachment $attachment): RedirectResponse
    {
        if ($invoice->isLocked()) {
            return back()->with('error', 'لا يمكن حذف مرفقات فاتورة مسددة.');
        }

        abort_unless($attachment->attachable_id === $invoice->id && $attachment->attachable_type === $invoice->getMorphClass(), 404);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'تم حذف المرفق.');
    }

    public function downloadAttachment(PurchaseInvoice $invoice, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_id === $invoice->id && $attachment->attachable_type === $invoice->getMorphClass(), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    private function formData(): array
    {
        $lastPurchases = PurchaseInvoiceItem::query()
            ->select(
                'purchase_invoice_items.item_id',
                'purchase_invoice_items.unit_cost',
                'purchase_invoice_items.profit_percent',
                'purchase_invoices.invoice_date',
                'purchase_invoices.number'
            )
            ->join('purchase_invoices', 'purchase_invoices.id', '=', 'purchase_invoice_items.purchase_invoice_id')
            ->whereNull('purchase_invoices.deleted_at')
            ->orderByDesc('purchase_invoices.invoice_date')
            ->orderByDesc('purchase_invoice_items.id')
            ->get()
            ->unique('item_id')
            ->mapWithKeys(function ($row) {
                return [$row->item_id => [
                    'unit_cost' => (float) $row->unit_cost,
                    'profit_percent' => (float) $row->profit_percent,
                    'invoice_date' => $row->invoice_date
                        ? \Illuminate\Support\Carbon::parse($row->invoice_date)->format('Y-m-d')
                        : '',
                    'number' => $row->number,
                ]];
            });

        return [
            'projects' => Project::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'items' => Item::with('category')->orderBy('name')->get(),
            'categories' => \App\Models\Category::orderBy('name')->get(),
            'lastPurchases' => $lastPurchases,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'invoice_date' => ['required', 'date'],
            'project_id' => ['required', 'exists:projects,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'lines.*.profit_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            ...SecureUpload::rules(),
        ], [
            'project_id.required' => 'المشروع مطلوب.',
            'supplier_id.required' => 'المورد مطلوب.',
            'lines.required' => 'أضف صنفاً واحداً على الأقل.',
            'lines.min' => 'أضف صنفاً واحداً على الأقل.',
        ]);
    }

    private function syncLines(PurchaseInvoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            $computed = PurchaseInvoiceItem::compute(
                (float) $line['quantity'],
                (float) $line['unit_cost'],
                (float) $line['profit_percent'],
            );

            $invoice->items()->create([
                'item_id' => $line['item_id'],
                ...$computed,
            ]);
        }

        $invoice->load('items');
        $invoice->recalculateTotals();
        $invoice->save();
    }

    private function syncRelatedClaims(PurchaseInvoice $invoice): void
    {
        $invoice->load('claimInvoices.claim.invoices');

        foreach ($invoice->claimInvoices as $row) {
            $claim = $row->claim;
            if (! $claim || $claim->isSettled()) {
                continue;
            }

            $row->update([
                'frozen_total_cost' => $invoice->total_cost,
                'frozen_total_profit' => $invoice->total_profit,
                'frozen_total_after_profit' => $invoice->total_after_profit,
            ]);

            $claim->load('invoices');
            $claim->update([
                'total_cost' => $claim->invoices->sum('frozen_total_cost'),
                'total_profit' => $claim->invoices->sum('frozen_total_profit'),
                'total_after_profit' => $claim->invoices->sum('frozen_total_after_profit'),
            ]);
        }
    }
}
