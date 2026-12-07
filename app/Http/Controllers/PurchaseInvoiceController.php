<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\FinancialClaim;
use App\Models\Item;
use App\Models\Project;
use App\Models\InvoiceHandover;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Support\Money;
use App\Support\Period;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $query = PurchaseInvoice::with(['project', 'supplier', 'items.supplier', 'claim'])->withExists('returns')->latest('invoice_date')->latest('id');

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->forSupplier($request->supplier_id);
        }

        $query->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);

        $invoices = $query->get();
        $projects = Project::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('invoices.index', compact('invoices', 'projects', 'suppliers', 'from', 'to'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->filled('claim')) {
            $claims = FinancialClaim::query()
                ->where('type', 'suppliers')
                ->where('status', 'settled')
                ->whereDoesntHave('purchaseInvoice')
                ->whereHas('suppliers', fn ($query) => $query->where('is_completion', false))
                ->with(['suppliers', 'project'])
                ->latest('claim_date')
                ->latest('id')
                ->get();

            $from = Period::from($request->get('from'));
            $to = Period::to($request->get('to'));
            $periodInvoices = PurchaseInvoice::query()
                ->whereDate('invoice_date', '>=', $from)
                ->whereDate('invoice_date', '<=', $to)
                ->get();

            return view('invoices.pick-claim', [
                'claims' => $claims,
                'from' => $from,
                'to' => $to,
                'stats' => [
                    'pending_count' => $claims->count(),
                    'pending_total' => Money::round($claims->sum('total_cost')),
                    'period_count' => $periodInvoices->count(),
                    'period_cost' => Money::round($periodInvoices->sum('total_cost')),
                    'period_profit' => Money::round($periodInvoices->sum('total_profit')),
                    'period_after' => Money::round($periodInvoices->sum('total_after_profit')),
                ],
            ]);
        }

        $claim = FinancialClaim::with(['suppliers', 'project', 'expenses'])->findOrFail($request->integer('claim'));

        if (! $claim->isSuppliers()) {
            return redirect()->route('claims.show', $claim)->with('error', 'فاتورة الشراء تُضاف لمطالبة الموردين فقط.');
        }

        if (! $claim->isSettled()) {
            return redirect()->route('claims.show', $claim)
                ->with('error', 'لا يمكن إضافة الفاتورة قبل تأكيد استلام مبلغ المطالبة.');
        }

        if ($claim->purchaseInvoice) {
            if ($claim->purchaseInvoice->canAmendItems()) {
                return redirect()->route('invoices.edit', $claim->purchaseInvoice)
                    ->with('success', 'هذه المطالبة لها فاتورة بالفعل. أكمل الأصناف هنا ثم احفظ التعديل.');
            }

            return redirect()->route('invoices.show', $claim->purchaseInvoice)
                ->with('error', 'هذه المطالبة مرتبطة بفاتورة بالفعل.');
        }

        if (! $claim->needsPurchaseInvoice()) {
            return redirect()->route('claims.show', $claim)
                ->with('error', 'هذه المطالبة استكمال فرق سعر ولا تحتاج فاتورة أصناف أو محضر تسليم.');
        }

        return view('invoices.form', array_merge($this->formData(), [
            'claim' => $claim,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        SecureUpload::dropEmpty($request);
        $data = $this->validated($request);
        $this->assertLineItemsMatchSupplierCategory($data);

        $claim = FinancialClaim::with(['purchaseInvoice', 'suppliers'])->findOrFail($data['financial_claim_id']);

        if (! $claim->isSuppliers() || ! $claim->needsPurchaseInvoice()) {
            return back()->with('error', 'لا يمكن ربط الفاتورة بهذه المطالبة.')->withInput();
        }

        if (! $claim->isSettled()) {
            return back()->with('error', 'لا يمكن إضافة الفاتورة قبل تأكيد استلام مبلغ المطالبة.')->withInput();
        }

        if ($claim->purchaseInvoice) {
            return $this->persistExistingInvoice($request, $claim->purchaseInvoice, $data);
        }

        $invoice = DB::transaction(function () use ($data, $request, $claim) {
            $invoice = PurchaseInvoice::create([
                'number' => PurchaseInvoice::nextNumber(),
                'invoice_date' => $data['invoice_date'],
                'project_id' => $claim->project_id ?: $data['project_id'],
                'financial_claim_id' => $claim->id,
                'supplier_id' => $this->headerSupplierId($data['lines']),
                'notes' => $data['notes'] ?? null,
                'payment_status' => 'paid',
                'paid_at' => now(),
                'created_by' => auth()->id(),
            ]);

            $this->syncLines($invoice, $data['lines']);
            if ($request->boolean('defer_shortfalls')) {
                $invoice->recordSupplierShortfalls();
            }

            return $invoice;
        });

        return $this->afterInvoiceSaved($invoice, $claim, created: true);
    }

    public function show(PurchaseInvoice $invoice): View
    {
        $invoice->load(['project', 'supplier', 'claim.suppliers', 'shortfalls.supplier', 'handovers.items', 'items.item.category', 'items.supplier', 'items.returns', 'items.handoverLines', 'returns.item', 'returns.invoiceItem.item', 'returns.supplier', 'attachments.supplier', 'creator']);

        return view('invoices.show', compact('invoice'));
    }

    public function edit(PurchaseInvoice $invoice): View|RedirectResponse
    {
        if (! $invoice->canAmendItems()) {
            return redirect()->route('invoices.show', $invoice)->with('error', 'لا يمكن تعديل هذه الفاتورة بعد التسليم أو تسجيل مرتجع.');
        }

        $invoice->load(['items.item', 'items.supplier', 'attachments.supplier', 'claim.suppliers', 'claim.project', 'claim.expenses']);

        return view('invoices.form', array_merge($this->formData(), compact('invoice')));
    }

    public function update(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        if (! $invoice->canAmendItems()) {
            return back()->with('error', 'لا يمكن تعديل هذه الفاتورة بعد التسليم أو تسجيل مرتجع.');
        }

        SecureUpload::dropEmpty($request);
        $data = $this->validated($request);
        $this->assertLineItemsMatchSupplierCategory($data);

        return $this->persistExistingInvoice($request, $invoice, $data);
    }

    public function destroy(PurchaseInvoice $invoice): RedirectResponse
    {
        if ($invoice->isLocked() || $invoice->claimInvoices()->exists()) {
            return back()->with('error', 'لا يمكن حذف فاتورة مسددة أو مدرجة في مطالبة.');
        }

        $invoice->load('claim.suppliers');
        $invoice->claim?->suppliers()->update(['credit_applied' => 0]);
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'تم حذف الفاتورة.');
    }

    public function print(PurchaseInvoice $invoice): View
    {
        $invoice->load(['project', 'supplier', 'claim', 'items.item', 'items.supplier', 'items.returns', 'returns.item', 'returns.invoiceItem.item', 'returns.supplier', 'creator']);

        return view('invoices.print', compact('invoice'));
    }

    public function pendingHandovers(): View
    {
        $invoices = PurchaseInvoice::query()
            ->with(['project', 'claim', 'items.item', 'items.supplier', 'items.handoverLines', 'handovers'])
            ->whereHas('items')
            ->where(function ($query) {
                $query->where(function ($fresh) {
                    $fresh->whereNull('handed_over_at')->whereDoesntHave('handovers');
                })->orWhere(function ($partial) {
                    $partial->whereHas('handovers')
                        ->whereHas('items', fn ($items) => $items->whereDoesntHave('handoverLines'));
                });
            })
            ->latest('invoice_date')
            ->latest('id')
            ->get()
            ->filter(fn ($invoice) => $invoice->hasPendingHandover())
            ->values();

        return view('invoices.pending-handovers', compact('invoices'));
    }

    public function handover(PurchaseInvoice $invoice): View
    {
        $invoice->load(['project', 'claim', 'handovers.items.item', 'handovers.items.supplier', 'items.item.category', 'items.supplier', 'items.handoverLines']);
        $pending = $invoice->unbatchedHandoverItems();
        $groups = $pending->groupBy(fn ($line) => $line->supplier_id ?: 0);

        return view('invoices.handover-pick', compact('invoice', 'pending', 'groups'));
    }

    public function previewHandover(PurchaseInvoice $invoice): View|RedirectResponse
    {
        $invoice->load(['project', 'items.item.category', 'items.supplier', 'items.handoverLines']);
        $items = $invoice->unbatchedHandoverItems();
        if ($items->isEmpty()) {
            return redirect()->route('invoices.handover', $invoice)->with('error', 'لا توجد أصناف لطباعتها.');
        }

        return view('invoices.handover', [
            'invoice' => $invoice,
            'handover' => null,
            'handoverItems' => $items,
        ]);
    }

    public function storeHandover(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:purchase_invoice_items,id'],
        ], [
            'item_ids.required' => 'حدّد صنفاً واحداً على الأقل لهذا المحضر.',
            'item_ids.min' => 'حدّد صنفاً واحداً على الأقل لهذا المحضر.',
        ]);

        $invoice->load(['items.handoverLines', 'handovers']);
        $pendingIds = $invoice->unbatchedHandoverItems()->pluck('id')->map(fn ($id) => (int) $id);
        $chosen = collect($data['item_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $invalid = $chosen->diff($pendingIds);
        if ($invalid->isNotEmpty()) {
            return back()->with('error', 'بعض الأصناف المحددة ليست من المتبقّي على هذه الفاتورة.')->withInput();
        }

        $handover = DB::transaction(function () use ($invoice, $chosen) {
            $sequence = ((int) $invoice->handovers()->max('sequence')) + 1;
            $handover = InvoiceHandover::create([
                'purchase_invoice_id' => $invoice->id,
                'sequence' => $sequence,
                'printed_at' => now(),
                'created_by' => auth()->id(),
            ]);
            foreach ($chosen as $itemId) {
                $handover->lines()->create(['purchase_invoice_item_id' => $itemId]);
            }
            $invoice->refresh()->load(['items.handoverLines', 'handovers']);
            if (! $invoice->hasPendingHandover()) {
                $invoice->markHandedOver();
            }

            return $handover;
        });

        return redirect()->route('invoices.handovers.show', [$invoice, $handover]);
    }

    public function showHandover(PurchaseInvoice $invoice, InvoiceHandover $handover): View
    {
        abort_unless((int) $handover->purchase_invoice_id === (int) $invoice->id, 404);
        $invoice->load(['project', 'items.item.category', 'items.handoverLines']);
        $handover->load(['items.item.category', 'items.supplier']);

        return view('invoices.handover', [
            'invoice' => $invoice,
            'handover' => $handover,
            'handoverItems' => $handover->items,
        ]);
    }

    public function returnHandover(PurchaseInvoice $invoice): View|RedirectResponse
    {
        $invoice->load(['project', 'items.item.category', 'items.returns', 'returns', 'claim']);
        if (! $invoice->hasReturns()) {
            return redirect()->route('invoices.show', $invoice)->with('error', 'لا يوجد مرتجع على هذه الفاتورة.');
        }

        return view('invoices.return-handover', compact('invoice'));
    }

    public function storeReturn(Request $request, PurchaseInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'purchase_invoice_item_id' => ['required', 'exists:purchase_invoice_items,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => 'كمية المرتجع مطلوبة.',
        ]);

        $line = $invoice->items()->whereKey($data['purchase_invoice_item_id'])->firstOrFail();
        $qty = (float) $data['quantity'];
        if ($qty - $line->remainingQuantity() > 0.0005) {
            return back()->with('error', 'كمية المرتجع أكبر من المتبقي من الصنف.');
        }

        $amount = round($qty * (float) $line->unit_cost, 3);
        SupplierReturn::create([
            'supplier_id' => $line->supplier_id ?: $invoice->supplier_id,
            'purchase_invoice_id' => $invoice->id,
            'purchase_invoice_item_id' => $line->id,
            'item_id' => $line->item_id,
            'quantity' => $qty,
            'unit_cost' => $line->unit_cost,
            'amount' => $amount,
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $invoice->load(['items.returns', 'claim.suppliers']);
        $invoice->recalculateTotals();
        $invoice->save();

        return redirect()
            ->route('invoices.return-handover', $invoice)
            ->with('success', 'تم تسجيل المرتجع. اطبع محضر استلام المرتجع ثم ارفعه بعد التوقيع.');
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

    private function persistExistingInvoice(Request $request, PurchaseInvoice $invoice, array $data): RedirectResponse
    {
        if (! $invoice->canAmendItems()) {
            return back()->with('error', 'لا يمكن تعديل هذه الفاتورة بعد التسليم أو تسجيل مرتجع.')->withInput();
        }

        $invoice->load('claim.suppliers');

        DB::transaction(function () use ($invoice, $data, $request) {
            $invoice->update([
                'invoice_date' => $data['invoice_date'],
                'project_id' => $invoice->claim?->project_id ?: $data['project_id'],
                'supplier_id' => $this->headerSupplierId($data['lines']),
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice->items()->delete();
            $this->syncLines($invoice, $data['lines']);
            if ($request->boolean('defer_shortfalls')) {
                $invoice->recordSupplierShortfalls();
            }
            $this->syncRelatedClaims($invoice);
        });

        $invoice->refresh()->load(['claim', 'shortfalls.supplier']);

        return $this->afterInvoiceSaved($invoice, $invoice->claim, created: false);
    }

    private function afterInvoiceSaved(PurchaseInvoice $invoice, ?FinancialClaim $claim, bool $created): RedirectResponse
    {
        $invoice->load(['claim', 'shortfalls.supplier']);
        $claim ??= $invoice->claim;

        if ($invoice->mismatchesClaim()) {
            $message = $created
                ? 'تم حفظ الفاتورة '.$invoice->number.'، لكن الأصناف لا تطابق مبلغ المطالبة بعد. أكمل باقي الأصناف ثم احفظ.'
                : 'تم تحديث الفاتورة '.$invoice->number.'، وما زال إجمالي الأصناف لا يطابق المطالبة. أكمل الباقي ثم احفظ.';

            return redirect()->route('invoices.edit', $invoice)->with('warning', $message);
        }

        $message = $created
            ? 'تم إصدار فاتورة الشراء '.$invoice->number.' وربطها بالمطالبة '.($claim?->number ?? '').'. ارفع مستندات الموردين من صفحة المستندات.'
            : 'تم تحديث الفاتورة '.$invoice->number.' لتشمل كل الأصناف.';

        if ($invoice->notableShortfalls()->isNotEmpty()) {
            $bits = $invoice->notableShortfalls()->map(fn ($gap) => ($gap->supplier?->name ?? 'مورد').' '.number_format((float) $gap->amount, 3, '.', ''));
            $message .= ' فُتح استكمال لاحق: '.$bits->implode('، ').'.';
        }

        if ($created && $claim) {
            return redirect()->route('claims.documents', $claim)->with('success', $message);
        }

        return redirect()->route('invoices.show', $invoice)->with('success', $message);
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
            'suppliers' => Supplier::with('category')->orderBy('name')->get(),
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
            'financial_claim_id' => [$request->route('invoice') ? 'nullable' : 'required', 'exists:financial_claims,id'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.supplier_id' => ['required', 'exists:suppliers,id'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'lines.*.profit_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'defer_shortfalls' => ['nullable', 'boolean'],
        ], [
            'project_id.required' => 'المشروع مطلوب.',
            'financial_claim_id.required' => 'اختر المطالبة المرتبطة بالفاتورة.',
            'lines.*.supplier_id.required' => 'اختر مورد الصنف.',
            'lines.required' => 'أضف صنفاً واحداً على الأقل.',
            'lines.min' => 'أضف صنفاً واحداً على الأقل.',
        ]);
    }

    private function assertLineItemsMatchSupplierCategory(array $data): void
    {
        $supplierIds = collect($data['lines'])->pluck('supplier_id')->unique()->filter();
        $itemIds = collect($data['lines'])->pluck('item_id')->unique()->filter();
        $suppliers = Supplier::whereIn('id', $supplierIds)->get()->keyBy('id');
        $items = Item::whereIn('id', $itemIds)->get()->keyBy('id');

        foreach ($data['lines'] as $index => $line) {
            $supplier = $suppliers->get($line['supplier_id']);
            $item = $items->get($line['item_id']);
            if (! $supplier?->category_id || ! $item) {
                continue;
            }
            if ((int) $item->category_id !== (int) $supplier->category_id) {
                throw ValidationException::withMessages([
                    "lines.{$index}.item_id" => 'الصنف لا ينتمي إلى فئة المورد المحدد.',
                ]);
            }
        }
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
                'supplier_id' => $line['supplier_id'],
                ...$computed,
            ]);
        }

        $invoice->load(['items.returns', 'claim.suppliers']);
        $invoice->applySupplierCredits();
        $invoice->recalculateTotals();
        $invoice->save();
    }

    private function headerSupplierId(array $lines): ?int
    {
        $first = $lines[array_key_first($lines)] ?? [];

        return isset($first['supplier_id']) ? (int) $first['supplier_id'] : null;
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
