<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\FinancialClaim;
use App\Models\GeneralExpense;
use App\Models\PurchaseInvoice;
use App\Models\TreasuryDeposit;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimController extends Controller
{
    public function index(): View
    {
        $claims = FinancialClaim::withCount(['invoices', 'expenses'])->latest('claim_date')->latest('id')->get();

        return view('claims.index', compact('claims'));
    }

    public function create(): View
    {
        $invoices = PurchaseInvoice::with(['project', 'supplier'])
            ->where('payment_status', 'unpaid')
            ->whereDoesntHave('claimInvoices')
            ->latest('invoice_date')
            ->get();

        $expenses = GeneralExpense::query()
            ->whereDoesntHave('claimExpenses')
            ->latest('expense_date')
            ->get();

        return view('claims.create', compact('invoices', 'expenses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $type = $request->input('type', 'invoices');

        if ($type === 'funding') {
            $data = $request->validate([
                'claim_date' => ['required', 'date'],
                'notes' => ['nullable', 'string'],
                'amount' => ['required', 'numeric', 'min:0.001'],
                'settle_now' => ['nullable', 'boolean'],
                ...SecureUpload::rules(),
            ], [
                'amount.required' => 'مبلغ التمويل مطلوب.',
            ]);

            $claim = DB::transaction(function () use ($data, $request) {
                $amount = (float) $data['amount'];
                $claim = FinancialClaim::create([
                    'number' => FinancialClaim::nextNumber(),
                    'type' => 'funding',
                    'claim_date' => $data['claim_date'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'issued',
                    'created_by' => auth()->id(),
                    'total_cost' => $amount,
                    'total_profit' => 0,
                    'total_after_profit' => 0,
                ]);

                SecureUpload::storeMany($request->file('attachments'), 'claims/'.$claim->id, $claim);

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
                'notes' => ['nullable', 'string'],
                'expense_ids' => ['required', 'array', 'min:1'],
                'expense_ids.*' => ['exists:general_expenses,id'],
                'settle_now' => ['nullable', 'boolean'],
                'received_amount' => ['nullable', 'numeric', 'min:0.001'],
                ...SecureUpload::rules(),
            ], [
                'expense_ids.required' => 'اختر مصروفاً واحداً على الأقل.',
            ]);

            $expenseRows = GeneralExpense::whereIn('id', $data['expense_ids'])->get();
            if ($expenseRows->contains(fn ($row) => $row->claimExpenses()->exists())) {
                return back()->with('error', 'بعض المصروفات مدرجة في مطالبة أخرى.')->withInput();
            }

            $claim = DB::transaction(function () use ($data, $expenseRows, $request) {
                $total = (float) $expenseRows->sum('amount');
                $claim = FinancialClaim::create([
                    'number' => FinancialClaim::nextNumber(),
                    'type' => 'expenses',
                    'claim_date' => $data['claim_date'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'issued',
                    'created_by' => auth()->id(),
                    'total_cost' => $total,
                    'total_profit' => 0,
                    'total_after_profit' => 0,
                ]);

                foreach ($expenseRows as $expense) {
                    $claim->expenses()->create([
                        'general_expense_id' => $expense->id,
                        'frozen_amount' => $expense->amount,
                    ]);
                }

                SecureUpload::storeMany($request->file('attachments'), 'claims/'.$claim->id, $claim);

                if ($request->boolean('settle_now')) {
                    $this->settleClaim($claim, $this->receivedAmount($request, $total));
                }

                return $claim;
            });

            return redirect()->route('claims.show', $claim)->with('success', 'تم إصدار مطالبة المصروفات.');
        }

        $data = $request->validate([
            'claim_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['exists:purchase_invoices,id'],
            'settle_now' => ['nullable', 'boolean'],
            ...SecureUpload::rules(),
        ], [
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
        $claim->load(['invoices.invoice.project', 'invoices.invoice.supplier', 'expenses.expense', 'attachments', 'creator', 'deposit']);

        return view('claims.show', compact('claim'));
    }

    public function print(FinancialClaim $claim): View
    {
        $claim->load(['invoices.invoice.project', 'invoices.invoice.supplier', 'expenses.expense', 'creator']);

        return view('claims.print', compact('claim'));
    }

    public function settle(Request $request, FinancialClaim $claim): RedirectResponse
    {
        if ($claim->isSettled()) {
            return back()->with('error', 'المطالبة مسددة مسبقاً.');
        }

        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'min:0.001'],
        ], [
            'received_amount.required' => 'المبلغ المستلم مطلوب.',
        ]);

        DB::transaction(function () use ($claim, $data) {
            $this->settleClaim($claim, (float) $data['received_amount']);
        });

        return back()->with('success', 'تم تسجيل الاستلام بمبلغ '.$data['received_amount'].' وإضافته إلى الخزينة.');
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

        foreach ($claim->invoices as $row) {
            $row->invoice?->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        foreach ($claim->expenses as $row) {
            $row->expense?->markPaid();
        }

        $kind = $claim->typeLabel();
        $deposit = TreasuryDeposit::create([
            'number' => TreasuryDeposit::nextNumber(),
            'amount' => $received,
            'deposit_date' => $claim->claim_date->toDateString(),
            'description' => 'استلام مطالبة '.$kind.' '.$claim->number.' (مطالب به '.\App\Support\Money::format($claim->total_cost).')',
            'created_by' => auth()->id(),
        ]);

        $claim->update([
            'status' => 'settled',
            'settled_at' => now(),
            'received_amount' => $received,
            'treasury_deposit_id' => $deposit->id,
        ]);
    }

    public function destroy(FinancialClaim $claim): RedirectResponse
    {
        if ($claim->isSettled()) {
            return back()->with('error', 'لا يمكن حذف مطالبة مسددة.');
        }

        $claim->delete();

        return redirect()->route('claims.index')->with('success', 'تم حذف المطالبة.');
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
}
