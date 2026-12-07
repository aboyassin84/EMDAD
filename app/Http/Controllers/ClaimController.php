<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\FinancialClaim;
use App\Models\InvoiceHandover;
use App\Models\GeneralExpense;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\TreasuryDeposit;
use App\Support\Money;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $supplierId = $request->integer('supplier_id') ?: null;

        $claims = FinancialClaim::with(['purchaseInvoice', 'project', 'suppliers'])
            ->withCount(['invoices', 'expenses', 'suppliers'])
            ->when($supplierId, function ($query) use ($supplierId) {
                $query->where(function ($inner) use ($supplierId) {
                    $inner->whereHas('suppliers', fn ($rows) => $rows->where('supplier_id', $supplierId))
                        ->orWhereHas('purchaseInvoice.items', fn ($items) => $items->where('supplier_id', $supplierId));
                });
            })
            ->latest('claim_date')
            ->latest('id')
            ->get();

        $suppliers = Supplier::orderBy('name')->get();
        $withoutInvoice = $claims->filter(fn ($claim) => $claim->isSuppliers() && $claim->needsPurchaseInvoice() && ! $claim->purchaseInvoice);
        $stats = [
            'count' => $claims->count(),
            'total' => Money::round($claims->sum('total_cost')),
            'pending_count' => $withoutInvoice->count(),
            'pending_total' => Money::round($withoutInvoice->sum('total_cost')),
        ];

        return view('claims.index', compact('claims', 'suppliers', 'supplierId', 'stats'));
    }

    public function create(): View
    {
        $expenses = GeneralExpense::query()
            ->where('payment_status', 'unpaid')
            ->whereDoesntHave('claimExpenses')
            ->latest('expense_date')
            ->get();

        $suppliers = Supplier::with(['returns', 'shortfalls'])->orderBy('name')->get();
        $projects = Project::where('is_active', true)->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $supplierClaims = FinancialClaim::query()
            ->where('type', 'suppliers')
            ->with('project')
            ->latest('id')
            ->get();

        return view('claims.create', compact('expenses', 'suppliers', 'projects', 'categories', 'supplierClaims'));
    }

    public function store(Request $request): RedirectResponse
    {
        SecureUpload::dropEmpty($request);
        $type = $request->input('type', 'suppliers');

        if ($type === 'funding') {
            $data = $request->validate([
                'claim_date' => ['required', 'date'],
                'project_id' => ['required', 'exists:projects,id'],
                'notes' => ['nullable', 'string'],
                'amount' => ['required', 'numeric', 'min:0.001'],
                'settle_now' => ['nullable', 'boolean'],
                ...SecureUpload::rules(),
            ], [
                'project_id.required' => 'المشروع مطلوب.',
                'amount.required' => 'مبلغ التمويل مطلوب.',
            ]);

            $claim = DB::transaction(function () use ($data, $request) {
                $amount = (float) $data['amount'];
                $claim = FinancialClaim::create([
                    'number' => FinancialClaim::nextNumber(),
                    'type' => 'funding',
                    'project_id' => $data['project_id'],
                    'claim_date' => $data['claim_date'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'issued',
                    'created_by' => auth()->id(),
                    'total_cost' => $amount,
                    'total_profit' => 0,
                    'total_after_profit' => 0,
                ]);

                SecureUpload::storeMany($request->file('attachments'), 'claims/'.$claim->id, $claim, ['kind' => 'original_claim']);

                if ($request->boolean('settle_now')) {
                    $this->settleClaim($claim, $this->receivedAmount($request, $amount));
                }

                return $claim;
            });

            $message = $request->boolean('settle_now')
                ? 'تم إصدار مطالبة التمويل وإيداع المبلغ في الخزينة.'
                : 'تم إصدار مطالبة التمويل. اطبعها ثم أكّد الاستلام لإضافة الرصيد.';

            return redirect()->route('claims.show', $claim)->with('success', $message);
        }

        if ($type === 'expenses') {
            $data = $request->validate([
                'claim_date' => ['required', 'date'],
                'project_id' => ['required', 'exists:projects,id'],
                'related_claim_id' => ['nullable', 'exists:financial_claims,id'],
                'notes' => ['nullable', 'string'],
                'expense_lines' => ['required', 'array', 'min:1'],
                'expense_lines.*.id' => ['nullable', 'exists:general_expenses,id'],
                'expense_lines.*.title' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.amount' => ['required', 'numeric', 'min:0.001'],
                'expense_lines.*.beneficiary_name' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.bank_name' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.account_number' => ['nullable', 'string', 'max:255'],
                'profit_percent' => ['nullable', 'numeric', 'min:0', 'max:1000'],
                'settle_now' => ['nullable', 'boolean'],
                'received_amount' => ['nullable', 'numeric', 'min:0.001'],
                ...SecureUpload::rules(),
            ], [
                'project_id.required' => 'المشروع مطلوب لمطالبة المصروفات.',
                'expense_lines.required' => 'أضف مصروفاً واحداً على الأقل.',
                'expense_lines.*.amount.required' => 'أدخل مبلغ المصروف.',
            ]);

            $claim = DB::transaction(function () use ($data, $request) {
                $percent = (float) ($data['profit_percent'] ?? 0);
                $claim = FinancialClaim::create([
                    'number' => FinancialClaim::nextNumber(),
                    'type' => 'expenses',
                    'project_id' => $data['project_id'],
                    'related_claim_id' => $data['related_claim_id'] ?? null,
                    'claim_date' => $data['claim_date'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'issued',
                    'created_by' => auth()->id(),
                    'total_cost' => 0,
                    'total_profit' => 0,
                    'total_after_profit' => 0,
                ]);

                foreach ($data['expense_lines'] as $line) {
                    $this->upsertClaimExpense($claim, [
                        'expense_id' => $line['id'] ?? null,
                        'title' => $line['title'] ?? null,
                        'amount' => $line['amount'] ?? null,
                        'beneficiary_name' => $line['beneficiary_name'] ?? null,
                        'bank_name' => $line['bank_name'] ?? null,
                        'account_number' => $line['account_number'] ?? null,
                    ], $percent);
                }

                $claim->refreshTotals();
                if ($claim->expenses()->count() < 1) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'expense_lines' => 'أضف مصروفاً واحداً على الأقل.',
                    ]);
                }
                SecureUpload::storeMany($request->file('attachments'), 'claims/'.$claim->id, $claim, ['kind' => 'original_claim']);

                if ($request->boolean('settle_now')) {
                    $this->settleClaim($claim, $this->receivedAmount($request, (float) $claim->total_cost));
                }

                return $claim;
            });

            $message = $request->boolean('settle_now')
                ? 'تم إصدار مطالبة المصروفات وتسجيل التحصيل.'
                : 'تم إصدار مطالبة المصروفات. اطبعها ثم أكّد الاستلام بعد التحصيل.';

            return redirect()->route('claims.show', $claim)->with('success', $message);
        }

        if ($type === 'suppliers' || $request->has('supplier_lines')) {
            $data = $request->validate([
                'claim_date' => ['required', 'date'],
                'project_id' => ['required', 'exists:projects,id'],
                'notes' => ['nullable', 'string'],
                'supplier_lines' => ['required', 'array', 'min:1'],
                'supplier_lines.*.supplier_id' => ['required', 'exists:suppliers,id'],
                'supplier_lines.*.description' => ['nullable', 'string', 'max:255'],
                'supplier_lines.*.amount' => ['required', 'numeric', 'min:0.001'],
                'supplier_lines.*.is_completion' => ['nullable', 'boolean'],
                'expense_lines' => ['nullable', 'array'],
                'expense_lines.*.id' => ['nullable', 'exists:general_expenses,id'],
                'expense_lines.*.title' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.amount' => ['nullable', 'numeric', 'min:0.001'],
                'expense_lines.*.beneficiary_name' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.bank_name' => ['nullable', 'string', 'max:255'],
                'expense_lines.*.account_number' => ['nullable', 'string', 'max:255'],
                'settle_now' => ['nullable', 'boolean'],
                ...SecureUpload::rules(),
            ], [
                'project_id.required' => 'المشروع مطلوب.',
                'supplier_lines.required' => 'أضف مورداً واحداً على الأقل.',
                'supplier_lines.*.supplier_id.required' => 'اختر المورد.',
                'supplier_lines.*.amount.required' => 'أدخل سعر المورد المعتمد.',
            ]);

            $claim = DB::transaction(function () use ($data, $request) {
                $claim = FinancialClaim::create([
                    'number' => FinancialClaim::nextNumber(),
                    'type' => 'suppliers',
                    'project_id' => $data['project_id'],
                    'claim_date' => $data['claim_date'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'issued',
                    'created_by' => auth()->id(),
                    'total_cost' => 0,
                    'total_profit' => 0,
                    'total_after_profit' => 0,
                ]);

                $this->syncSupplierLines($claim, $data['supplier_lines']);
                $this->syncExpenseLines($claim, $data['expense_lines'] ?? []);
                $this->storeClaimKindFiles($request, $claim, 'original_claim');
                $this->storeSupplierClaimFiles($request, $claim);

                if ($request->boolean('settle_now')) {
                    $this->settleClaim($claim, $this->receivedAmount($request, (float) $claim->total_cost));
                }

                return $claim;
            });

            $message = $request->boolean('settle_now')
                ? 'تم إصدار مطالبة الموردين وتسجيل الاستلام. التحويل للمورد لا يدخل الخزينة.'
                : 'تم إصدار مطالبة الموردين. اطبعها للإدارة ثم أكّد الاستلام بعد تحصيل المبلغ.';

            return redirect()->route('claims.show', $claim)->with('success', $message);
        }

        $data = $request->validate([
            'claim_date' => ['required', 'date'],
            'project_id' => ['required', 'exists:projects,id'],
            'notes' => ['nullable', 'string'],
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['exists:purchase_invoices,id'],
            'settle_now' => ['nullable', 'boolean'],
            ...SecureUpload::rules(),
        ], [
            'project_id.required' => 'المشروع مطلوب.',
            'invoice_ids.required' => 'اختر فاتورة واحدة على الأقل.',
        ]);

        $invoices = PurchaseInvoice::whereIn('id', $data['invoice_ids'])->get();

        if ($invoices->contains(fn ($invoice) => $invoice->isPaid() || $invoice->claimInvoices()->exists())) {
            return back()->with('error', 'بعض الفواتير مسددة أو مدرجة في مطالبة أخرى.')->withInput();
        }

        $claim = DB::transaction(function () use ($data, $invoices, $request) {
            $claim = FinancialClaim::create([
                'number' => FinancialClaim::nextNumber(),
                'type' => 'invoices',
                'project_id' => $data['project_id'],
                'claim_date' => $data['claim_date'],
                'notes' => $data['notes'] ?? null,
                'status' => $request->boolean('settle_now') ? 'settled' : 'issued',
                'settled_at' => $request->boolean('settle_now') ? now() : null,
                'created_by' => auth()->id(),
                'total_cost' => 0,
                'total_profit' => 0,
                'total_after_profit' => 0,
            ]);

            foreach ($invoices as $invoice) {
                $claim->invoices()->create([
                    'purchase_invoice_id' => $invoice->id,
                    'frozen_total_cost' => $invoice->total_cost,
                    'frozen_total_profit' => $invoice->total_profit,
                    'frozen_total_after_profit' => $invoice->total_after_profit,
                ]);

                if ($request->boolean('settle_now')) {
                    $invoice->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }
            }

            $claim->update([
                'total_cost' => $invoices->sum('total_cost'),
                'total_profit' => $invoices->sum('total_profit'),
                'total_after_profit' => $invoices->sum('total_after_profit'),
            ]);

            SecureUpload::storeMany($request->file('attachments'), 'claims/'.$claim->id, $claim);

            if ($request->boolean('settle_now')) {
                $this->settleClaim($claim, $this->receivedAmount($request, (float) $invoices->sum('total_cost')));
            }

            return $claim;
        });

        $message = $request->boolean('settle_now')
            ? 'تم إصدار المطالبة وتسجيل الاستلام.'
            : 'تم إصدار المطالبة. يمكنك طباعتها ثم تسجيل المبلغ المستلم لاحقاً.';

        return redirect()->route('claims.show', $claim)->with('success', $message);
    }

    public function show(FinancialClaim $claim): View
    {
        $claim->load(['project', 'invoices.invoice.project', 'invoices.invoice.supplier', 'invoices.invoice.items.supplier', 'purchaseInvoice.returns', 'purchaseInvoice.shortfalls', 'purchaseInvoice.handovers', 'purchaseInvoice.items.handoverLines', 'purchaseInvoice.items.supplier', 'suppliers.supplier.shortfalls', 'suppliers.shortfall.sourceClaim', 'expenses.expense', 'attachments.supplier', 'creator', 'deposit', 'relatedClaim', 'purchaseInvoice.attachments']);
        $suppliers = $claim->canAddSuppliers()
            ? Supplier::with(['returns', 'shortfalls'])->orderBy('name')->get()
            : collect();
        $categories = $claim->canAddSuppliers()
            ? Category::orderBy('name')->get()
            : collect();
        $availableExpenses = $claim->canEditExpenses()
            ? GeneralExpense::query()
                ->where('payment_status', 'unpaid')
                ->whereDoesntHave('claimExpenses')
                ->latest('expense_date')
                ->get()
            : collect();

        return view('claims.show', compact('claim', 'suppliers', 'categories', 'availableExpenses'));
    }

    public function pendingDocuments(): View
    {
        $claims = FinancialClaim::query()
            ->where('type', 'suppliers')
            ->where('status', 'settled')
            ->with(['project', 'suppliers', 'attachments', 'purchaseInvoice.attachments', 'purchaseInvoice.returns', 'purchaseInvoice.handovers.attachments'])
            ->latest('settled_at')
            ->latest('id')
            ->get()
            ->map(function (FinancialClaim $claim) {
                $missing = $claim->missingDocuments();
                $gaps = $claim->attachmentGaps();
                if ($gaps === []) {
                    return null;
                }

                return (object) [
                    'claim' => $claim,
                    'gaps' => $gaps,
                    'general' => $missing['general'],
                    'suppliers' => $missing['suppliers'],
                ];
            })
            ->filter()
            ->values();

        return view('claims.pending-documents', compact('claims'));
    }

    public function documents(FinancialClaim $claim): View
    {
        $claim->load(['project', 'suppliers.supplier', 'attachments.supplier', 'purchaseInvoice.attachments', 'purchaseInvoice.returns', 'purchaseInvoice.handovers.attachments']);
        $gaps = $claim->attachmentGaps();
        $focusSupplier = (int) request('supplier');
        $focusLine = (int) request('line');

        return view('claims.documents', compact('claim', 'gaps', 'focusSupplier', 'focusLine'));
    }

    public function print(FinancialClaim $claim): View
    {
        $claim->load(['project', 'invoices.invoice.project', 'invoices.invoice.supplier', 'invoices.invoice.items.supplier', 'suppliers.supplier', 'expenses.expense', 'creator', 'relatedClaim']);

        return view('claims.print', compact('claim'));
    }

    public function settle(Request $request, FinancialClaim $claim): RedirectResponse
    {
        if ($claim->isSettled()) {
            return back()->with('error', 'المطالبة مسددة مسبقاً.');
        }

        SecureUpload::dropEmpty($request);

        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'min:0.001'],
            ...SecureUpload::rules(),
        ], [
            'received_amount.required' => 'المبلغ المستلم مطلوب.',
        ]);

        DB::transaction(function () use ($claim, $data, $request) {
            $this->storeClaimKindFiles($request, $claim, 'transfer');
            $this->storeClaimKindFiles($request, $claim, 'signed_handover', 'handover_files');
            if ($request->hasFile('handover_files')) {
                $this->markClaimGoodsHandedOver($claim);
            }
            $this->settleClaim($claim, (float) $data['received_amount']);
        });

        $message = $claim->isFunding()
            ? 'تم تسجيل الاستلام بمبلغ '.$data['received_amount'].' وإضافته إلى الخزينة.'
            : 'تم تسجيل الاستلام بمبلغ '.$data['received_amount'].'. التحويل للمورد لا يدخل الخزينة.';

        return back()->with('success', $message);
    }

    private function receivedAmount(Request $request, float $fallback): float
    {
        return $request->filled('received_amount')
            ? (float) $request->input('received_amount')
            : $fallback;
    }

    private function settleClaim(FinancialClaim $claim, float $received): void
    {
        $claim->load(['invoices.invoice', 'expenses.expense']);

        if ($claim->isInvoices()) {
            foreach ($claim->invoices as $row) {
                $row->invoice?->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);
            }
        }

        $claim->load('purchaseInvoice');
        if ($claim->purchaseInvoice && ! $claim->purchaseInvoice->isPaid()) {
            $claim->purchaseInvoice->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        foreach ($claim->expenses as $row) {
            $row->expense?->markPaid();
        }

        $kind = $claim->typeLabel();
        $depositId = null;
        if ($claim->isFunding()) {
            $deposit = TreasuryDeposit::create([
                'number' => TreasuryDeposit::nextNumber(),
                'amount' => $received,
                'deposit_date' => $claim->claim_date->toDateString(),
                'description' => 'استلام مطالبة '.$kind.' '.$claim->number.' (مطالب به '.\App\Support\Money::format($claim->total_cost).')',
                'created_by' => auth()->id(),
            ]);
            $depositId = $deposit->id;
        }

        $claim->update([
            'status' => 'settled',
            'settled_at' => now(),
            'received_amount' => $received,
            'treasury_deposit_id' => $depositId,
        ]);
    }

    public function unsettle(FinancialClaim $claim): RedirectResponse
    {
        if (! $claim->canUnsettle()) {
            return back()->with('error', 'لا يمكن التراجع عن الاستلام بعد إصدار فاتورة لهذه المطالبة.');
        }

        DB::transaction(function () use ($claim) {
            $claim->load(['expenses.expense', 'invoices.invoice', 'deposit']);

            foreach ($claim->expenses as $row) {
                $row->expense?->markUnpaid();
            }

            foreach ($claim->invoices as $row) {
                $row->invoice?->update([
                    'payment_status' => 'unpaid',
                    'paid_at' => null,
                ]);
            }

            $deposit = $claim->deposit;
            $claim->update([
                'status' => 'issued',
                'settled_at' => null,
                'received_amount' => null,
                'treasury_deposit_id' => null,
            ]);
            $deposit?->delete();
        });

        return back()->with('success', 'تم التراجع عن تأكيد الاستلام. المطالبة عادت صادرة.');
    }

    public function destroy(FinancialClaim $claim): RedirectResponse
    {
        if (! $claim->canDelete()) {
            return back()->with('error', 'لا يمكن حذف مطالبة بعد تأكيد الاستلام أو وجود فاتورة.');
        }

        DB::transaction(function () use ($claim) {
            $claim->expenses()->delete();
            $claim->suppliers()->delete();
            $claim->invoices()->delete();
            $claim->delete();
        });

        return redirect()->route('claims.index')->with('success', 'تم حذف المطالبة.');
    }

    public function storeAttachments(Request $request, FinancialClaim $claim): RedirectResponse
    {
        SecureUpload::dropEmpty($request);

        $request->validate(SecureUpload::rules(), [
            'attachments.required' => 'اختر صورة التحويل أو المرفق.',
        ]);

        $kind = $request->input('kind', 'transfer');
        if (! in_array($kind, ['transfer', 'signed_handover', 'signed_return_handover', 'original_claim', 'invoice_copy'], true)) {
            $kind = 'transfer';
        }

        $handoverId = $this->resolvedHandoverId($request, $claim);
        $this->storeSupplierClaimFiles($request, $claim);
        $this->storeClaimKindFiles($request, $claim, $kind, 'attachments', $handoverId);
        $this->storeClaimKindFiles($request, $claim, 'signed_handover', 'handover_files', $handoverId);
        if ($kind === 'signed_handover' || $request->hasFile('handover_files')) {
            $this->markClaimGoodsHandedOver($claim);
        }

        if (! $request->hasFile('attachments') && ! $request->hasFile('handover_files') && ! $request->hasFile('supplier_files')) {
            return back()->with('error', 'اختر ملفاً للرفع.');
        }

        return back()->with('success', 'تم رفع المرفقات.');
    }

    public function updateSuppliers(Request $request, FinancialClaim $claim): RedirectResponse
    {
        if (! $claim->canEditSuppliers()) {
            return back()->with('error', 'لا يمكن تعديل موردي مطالبة مرتبطة بفاتورة.');
        }

        $adding = collect($request->input('supplier_lines', []))->contains(fn ($line) => empty($line['id'] ?? null));
        if ($adding && ! $claim->canAddSuppliers()) {
            return back()->with('error', 'إضافة مورد جديد متاحة فقط قبل تأكيد استلام المطالبة.');
        }

        $data = $request->validate([
            'supplier_lines' => ['required', 'array', 'min:1'],
            'supplier_lines.*.id' => ['nullable', 'exists:financial_claim_suppliers,id'],
            'supplier_lines.*.supplier_id' => ['required', 'exists:suppliers,id'],
            'supplier_lines.*.description' => ['nullable', 'string', 'max:255'],
            'supplier_lines.*.amount' => ['required', 'numeric', 'min:0.001'],
            'supplier_lines.*.is_completion' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($claim, $data) {
            $keep = [];
            $currentCredits = $claim->suppliers
                ->groupBy('supplier_id')
                ->map(fn ($rows) => (float) $rows->sum('credit_applied'));
            $remaining = [];
            foreach ($data['supplier_lines'] as $line) {
                $supplier = Supplier::findOrFail($line['supplier_id']);
                $row = ! empty($line['id'])
                    ? $claim->suppliers()->whereKey($line['id'])->first()
                    : null;
                if (! array_key_exists($supplier->id, $remaining)) {
                    $remaining[$supplier->id] = $supplier->creditBalance() + ($currentCredits[$supplier->id] ?? 0);
                }
                $payload = $this->supplierLinePayload($supplier, $line, $row, $remaining[$supplier->id]);
                $remaining[$supplier->id] = max(0, $remaining[$supplier->id] - (float) $payload['credit_applied']);
                if ($row) {
                    $row->update($payload);
                    $keep[] = $row->id;
                } else {
                    $keep[] = $claim->suppliers()->create($payload)->id;
                }
            }
            $claim->suppliers()->whereNotIn('id', $keep)->delete();
            $claim->refreshTotals();
        });

        return back()->with('success', 'تم تحديث موردي المطالبة.');
    }

    public function destroySupplier(FinancialClaim $claim, $supplierLine): RedirectResponse
    {
        if (! $claim->canEditSuppliers()) {
            return back()->with('error', 'لا يمكن حذف مورد من مطالبة مرتبطة بفاتورة.');
        }

        $row = $claim->suppliers()->whereKey($supplierLine)->firstOrFail();
        $row->delete();
        $claim->refreshTotals();

        return back()->with('success', 'تم حذف المورد من المطالبة.');
    }

    public function updateExpenses(Request $request, FinancialClaim $claim): RedirectResponse
    {
        if (! $claim->canEditExpenses()) {
            return back()->with('error', 'لا يمكن تعديل مصروفات مطالبة بعد تأكيد الاستلام أو وجود فاتورة.');
        }

        $rules = [
            'expense_lines' => [$claim->isExpenses() ? 'required' : 'nullable', 'array'],
            'expense_lines.*.id' => ['nullable', 'exists:financial_claim_expenses,id'],
            'expense_lines.*.expense_id' => ['nullable', 'exists:general_expenses,id'],
            'expense_lines.*.title' => ['nullable', 'string', 'max:255'],
            'expense_lines.*.amount' => ['required_with:expense_lines', 'numeric', 'min:0.001'],
            'expense_lines.*.beneficiary_name' => ['nullable', 'string', 'max:255'],
            'expense_lines.*.bank_name' => ['nullable', 'string', 'max:255'],
            'expense_lines.*.account_number' => ['nullable', 'string', 'max:255'],
            'profit_percent' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];

        if ($claim->isExpenses()) {
            $rules['expense_lines'] = ['required', 'array', 'min:1'];
        }

        $data = $request->validate($rules, [
            'expense_lines.required' => 'أضف مصروفاً واحداً على الأقل.',
            'expense_lines.min' => 'أضف مصروفاً واحداً على الأقل.',
            'expense_lines.*.amount.required_with' => 'أدخل مبلغ المصروف.',
        ]);

        $lines = $data['expense_lines'] ?? [];
        if ($claim->isExpenses() && $lines === []) {
            return back()->with('error', 'مطالبة المصروفات يجب أن تحتوي على مصروف واحد على الأقل.')->withInput();
        }

        $percent = $claim->isExpenses()
            ? (float) ($data['profit_percent'] ?? $claim->expenses->first()?->profit_percent ?? 0)
            : 0;

        DB::transaction(function () use ($claim, $lines, $percent) {
            $keep = [];
            foreach ($lines as $line) {
                $row = $this->upsertClaimExpense($claim, $line, $percent);
                if ($row) {
                    $keep[] = $row->id;
                }
            }
            $claim->expenses()->whereNotIn('id', $keep)->delete();
            $claim->refreshTotals();
        });

        return back()->with('success', 'تم تحديث مصروفات المطالبة.');
    }

    public function destroyExpense(FinancialClaim $claim, $expenseLine): RedirectResponse
    {
        if (! $claim->canEditExpenses()) {
            return back()->with('error', 'لا يمكن حذف مصروف من مطالبة بعد تأكيد الاستلام أو وجود فاتورة.');
        }

        $row = $claim->expenses()->whereKey($expenseLine)->firstOrFail();
        if ($claim->isExpenses() && $claim->expenses()->count() <= 1) {
            return back()->with('error', 'لا يمكن حذف آخر مصروف من مطالبة المصروفات. احذف المطالبة بالكامل إن لزم.');
        }

        $row->delete();
        $claim->refreshTotals();

        return back()->with('success', 'تم حذف المصروف من المطالبة.');
    }

    private function syncSupplierLines(FinancialClaim $claim, array $lines): void
    {
        $remaining = [];
        foreach ($lines as $line) {
            $supplier = Supplier::findOrFail($line['supplier_id']);
            $left = $remaining[$supplier->id] ?? $supplier->creditBalance();
            $claim->suppliers()->create($this->supplierLinePayload($supplier, $line, null, $left));
            $remaining[$supplier->id] = $left - min($left, (float) $line['amount']);
        }
        $claim->refreshTotals();
    }

    private function syncExpenseLines(FinancialClaim $claim, array $lines): void
    {
        foreach ($lines as $line) {
            $this->upsertClaimExpense($claim, [
                'expense_id' => $line['id'] ?? null,
                'title' => $line['title'] ?? null,
                'amount' => $line['amount'] ?? null,
                'beneficiary_name' => $line['beneficiary_name'] ?? null,
                'bank_name' => $line['bank_name'] ?? null,
                'account_number' => $line['account_number'] ?? null,
            ], 0);
        }

        $claim->refreshTotals();
    }

    private function upsertClaimExpense(FinancialClaim $claim, array $line, float $percent)
    {
        $row = ! empty($line['id'])
            ? $claim->expenses()->whereKey($line['id'])->first()
            : null;

        $expense = $row?->expense;
        if (! $expense && ! empty($line['expense_id'])) {
            $expense = GeneralExpense::query()
                ->whereKey($line['expense_id'])
                ->where('payment_status', 'unpaid')
                ->whereDoesntHave('claimExpenses')
                ->first();
        }

        if (! $expense && ! empty($line['title']) && isset($line['amount']) && (float) $line['amount'] > 0) {
            $expense = GeneralExpense::create([
                'number' => GeneralExpense::nextNumber(),
                'expense_date' => $claim->claim_date->toDateString(),
                'title' => $line['title'],
                'amount' => $line['amount'],
                'payment_status' => 'unpaid',
                'created_by' => auth()->id(),
                ...$this->expenseBankPayload($line),
            ]);
        }

        if (! $expense) {
            return null;
        }

        $updates = $this->expenseBankPayload($line);
        if (! empty($line['title'])) {
            $updates['title'] = $line['title'];
        }
        if (isset($line['amount']) && (float) $line['amount'] > 0) {
            $updates['amount'] = $line['amount'];
        }
        if ($updates !== []) {
            $expense->update($updates);
        }

        $cost = (float) $expense->amount;
        $lineProfit = round($cost * ($percent / 100), 3);
        $lineAfter = round($cost + $lineProfit, 3);
        $payload = [
            'general_expense_id' => $expense->id,
            'frozen_amount' => $cost,
            'profit_percent' => $percent,
            'frozen_profit' => $lineProfit,
            'frozen_after' => $lineAfter,
        ];

        if ($row) {
            $row->update($payload);

            return $row;
        }

        return $claim->expenses()->create($payload);
    }

    private function expenseBankPayload(array $line): array
    {
        $payload = [];
        foreach (['beneficiary_name', 'bank_name', 'account_number'] as $field) {
            if (array_key_exists($field, $line)) {
                $payload[$field] = $line[$field] !== '' ? $line[$field] : null;
            }
        }

        return $payload;
    }

    private function supplierLinePayload(Supplier $supplier, array $line, $existing = null, ?float $remainingCredit = null): array
    {
        $amount = (float) $line['amount'];
        $rawCompletion = $line['is_completion'] ?? false;
        if (is_array($rawCompletion)) {
            $rawCompletion = end($rawCompletion);
        }
        $isCompletion = filter_var($rawCompletion, FILTER_VALIDATE_BOOLEAN);
        $credit = $isCompletion ? 0.0 : min(max(0, (float) ($remainingCredit ?? 0)), $amount);
        $description = $line['description'] ?? null;
        $shortfallId = $existing?->supplier_shortfall_id;
        if ($isCompletion) {
            $open = $supplier->openShortfall();
            $open?->loadMissing('sourceClaim');
            $shortfallId = $open?->id;
            if (! filled($description)) {
                $source = $open?->sourceClaim?->number;
                $description = $source
                    ? 'استكمال فرق سعر عن المطالبة '.$source
                    : 'استكمال فرق سعر سابق';
            }
        }

        return [
            'supplier_id' => $supplier->id,
            'supplier_name' => $supplier->name,
            'beneficiary_name' => $supplier->beneficiary_name,
            'bank_name' => $supplier->bank_name,
            'account_number' => $supplier->account_number,
            'description' => $description,
            'amount' => $amount,
            'credit_applied' => round($credit, 3),
            'is_completion' => $isCompletion,
            'supplier_shortfall_id' => $isCompletion ? $shortfallId : null,
        ];
    }

    private function markClaimGoodsHandedOver(FinancialClaim $claim): void
    {
        $claim->loadMissing(['purchaseInvoice.items.handoverLines', 'purchaseInvoice.handovers', 'invoices.invoice']);
        $invoice = $claim->purchaseInvoice;
        if ($invoice && ! $invoice->hasPendingHandover()) {
            $invoice->markHandedOver();
        }
        foreach ($claim->invoices as $row) {
            $linked = $row->invoice;
            if ($linked && ! $linked->hasPendingHandover()) {
                $linked->markHandedOver();
            }
        }
    }

    private function resolvedHandoverId(Request $request, FinancialClaim $claim): ?int
    {
        $handoverId = $request->integer('invoice_handover_id');
        if ($handoverId < 1) {
            return null;
        }

        $claim->loadMissing('purchaseInvoice');
        $invoiceId = $claim->purchaseInvoice?->id;
        if (! $invoiceId) {
            return null;
        }

        $owns = InvoiceHandover::query()
            ->whereKey($handoverId)
            ->where('purchase_invoice_id', $invoiceId)
            ->exists();

        return $owns ? $handoverId : null;
    }

    private function storeClaimKindFiles(Request $request, FinancialClaim $claim, string $kind, string $input = 'attachments', ?int $handoverId = null): void
    {
        $files = $request->file($input);
        $attributes = ['kind' => $kind];
        if ($handoverId) {
            $attributes['invoice_handover_id'] = $handoverId;
        }
        SecureUpload::storeMany(is_array($files) ? $files : null, 'claims/'.$claim->id, $claim, $attributes);
    }

    private function storeSupplierClaimFiles(Request $request, FinancialClaim $claim): void
    {
        $bags = $request->file('supplier_files', []);
        if (! is_array($bags)) {
            return;
        }
        $kinds = ['invoice' => 'invoice_copy', 'transfer' => 'transfer'];
        foreach ($bags as $lineId => $filesByKind) {
            $lineId = (int) $lineId;
            if ($lineId < 1 || ! is_array($filesByKind)) {
                continue;
            }
            $line = $claim->suppliers()->whereKey($lineId)->first();
            if (! $line) {
                continue;
            }
            foreach ($kinds as $input => $kind) {
                $files = $filesByKind[$input] ?? null;
                SecureUpload::storeMany(
                    is_array($files) ? $files : null,
                    'claims/'.$claim->id.'/lines/'.$line->id,
                    $claim,
                    [
                        'kind' => $kind,
                        'supplier_id' => $line->supplier_id,
                        'financial_claim_supplier_id' => $line->id,
                    ]
                );
            }
        }
    }

    public function destroyAttachment(FinancialClaim $claim, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable_id === $claim->id && $attachment->attachable_type === $claim->getMorphClass(), 404);
        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'تم حذف المرفق.');
    }

    public function downloadAttachment(FinancialClaim $claim, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_id === $claim->id && $attachment->attachable_type === $claim->getMorphClass(), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    public function inlineAttachment(FinancialClaim $claim, Attachment $attachment): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($attachment->attachable_id === $claim->id && $attachment->attachable_type === $claim->getMorphClass(), 404);
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        $name = str_replace(['"', "\r", "\n"], '', (string) $attachment->original_name);

        return response()->file(Storage::disk('public')->path($attachment->file_path), [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
    }

    public function printAttachment(FinancialClaim $claim, Attachment $attachment): View
    {
        abort_unless($attachment->attachable_id === $claim->id && $attachment->attachable_type === $claim->getMorphClass(), 404);
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        return view('claims.attachment-print', compact('claim', 'attachment'));
    }
}
