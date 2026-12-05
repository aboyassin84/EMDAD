<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\GeneralExpense;
use App\Support\Period;
use App\Support\SecureUpload;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $expenses = GeneralExpense::with(['creator', 'attachments'])
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->latest('expense_date')
            ->latest('id')
            ->get();

        return view('expenses.index', [
            'expenses' => $expenses,
            'from' => $from,
            'to' => $to,
            'periodTotal' => \App\Support\Money::round($expenses->sum('amount')),
            'periodPaid' => \App\Support\Money::round($expenses->where('payment_status', 'paid')->sum('amount')),
            'balance' => Treasury::balance(),
            'paidTotal' => Treasury::paidExpensesTotal(),
        ]);
    }

    public function print(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $expenses = GeneralExpense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->latest('expense_date')
            ->latest('id')
            ->get();

        return view('expenses.print', [
            'expenses' => $expenses,
            'from' => $from,
            'to' => $to,
            'periodTotal' => \App\Support\Money::round($expenses->sum('amount')),
            'periodPaid' => \App\Support\Money::round($expenses->where('payment_status', 'paid')->sum('amount')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'pay_now' => ['nullable', 'boolean'],
            'expenses' => ['required', 'array', 'min:1'],
            'expenses.*.title' => ['required', 'string', 'max:255'],
            'expenses.*.amount' => ['required', 'numeric', 'min:0.001'],
            'expenses.*.notes' => ['nullable', 'string'],
            'expenses.*.beneficiary_name' => ['nullable', 'string', 'max:255'],
            'expenses.*.bank_name' => ['nullable', 'string', 'max:255'],
            'expenses.*.account_number' => ['nullable', 'string', 'max:255'],
            'expenses.*.attachments' => ['nullable', 'array', 'max:'.SecureUpload::MAX_FILES],
            'expenses.*.attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:'.SecureUpload::MAX_KILOBYTES],
        ], [
            'expenses.required' => 'أضف مصروفاً واحداً على الأقل.',
            'expenses.*.title.required' => 'بيان المصروف مطلوب.',
            'expenses.*.amount.required' => 'المبلغ مطلوب.',
            'expenses.*.amount.min' => 'المبلغ يجب أن يكون أكبر من صفر.',
        ]);

        $payNow = $request->boolean('pay_now');
        $count = 0;

        DB::transaction(function () use ($request, $data, $payNow, &$count) {
            foreach ($data['expenses'] as $index => $row) {
                $expense = GeneralExpense::create([
                    'number' => GeneralExpense::nextNumber(),
                    'expense_date' => $data['expense_date'],
                    'title' => $row['title'],
                    'amount' => $row['amount'],
                    'notes' => $row['notes'] ?? null,
                    'beneficiary_name' => $row['beneficiary_name'] ?? null,
                    'bank_name' => ($row['bank_name'] ?? '') !== '' ? $row['bank_name'] : null,
                    'account_number' => $row['account_number'] ?? null,
                    'payment_status' => $payNow ? 'paid' : 'unpaid',
                    'paid_at' => $payNow ? now() : null,
                    'created_by' => auth()->id(),
                ]);

                $files = $request->file('expenses.'.$index.'.attachments');
                SecureUpload::storeMany(is_array($files) ? $files : null, 'expenses/'.$expense->id, $expense);
                $count++;
            }
        });

        return redirect()->route('expenses.index', ['tab' => 'history'])->with('success', $payNow
            ? 'تم تسجيل '.$count.' مصروف وصرفها من الخزينة.'
            : 'تم تسجيل '.$count.' مصروف. يمكنك صرفها من الخزينة أو إدراجها في مطالبة.');
    }

    public function pay(GeneralExpense $expense): RedirectResponse
    {
        if ($expense->isPaid()) {
            return back()->with('error', 'المصروف مصروف مسبقاً من الخزينة.');
        }

        $expense->markPaid();

        return back()->with('success', 'تم صرف المصروف من الخزينة.');
    }

    public function destroy(GeneralExpense $expense): RedirectResponse
    {
        if ($expense->isPaid() || $expense->claimExpenses()->exists()) {
            return back()->with('error', 'لا يمكن حذف مصروف مصروف أو مدرج في مطالبة.');
        }

        $expense->delete();

        return back()->with('success', 'تم حذف المصروف.');
    }

    public function downloadAttachment(GeneralExpense $expense, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_id === $expense->id && $attachment->attachable_type === $expense->getMorphClass(), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }
}
