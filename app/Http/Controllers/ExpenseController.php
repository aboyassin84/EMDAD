<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\GeneralExpense;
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
    public function index(): View
    {
        $expenses = GeneralExpense::with(['creator', 'attachments'])->latest('expense_date')->latest('id')->get();

        return view('expenses.index', [
            'expenses' => $expenses,
            'balance' => Treasury::balance(),
            'paidTotal' => Treasury::paidExpensesTotal(),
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
