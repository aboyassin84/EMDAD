<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\TreasuryDeposit;
use App\Support\Period;
use App\Support\SecureUpload;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TreasuryController extends Controller
{
    public function index(Request $request): View
    {
        $deposits = TreasuryDeposit::with(['creator', 'attachments', 'claim.project'])->latest('deposit_date')->latest('id')->get();
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        return view('treasury.index', array_merge([
            'deposits' => $deposits,
            'balance' => Treasury::balance(),
            'depositsTotal' => Treasury::depositsTotal(),
            'paidTotal' => Treasury::paidOutTotal(),
            'paidInvoicesTotal' => Treasury::paidInvoicesTotal(),
            'paidExpensesTotal' => Treasury::paidExpensesTotal(),
        ], Treasury::ledger($from, $to)));
    }

    public function movementsPrint(Request $request): View
    {
        return view('treasury.movements-print', Treasury::ledger(
            Period::from($request->get('from')),
            Period::to($request->get('to'))
        ) + [
            'balance' => Treasury::balance(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.001'],
            'deposit_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            ...SecureUpload::rules(),
        ], [
            'amount.required' => 'المبلغ مطلوب.',
            'description.required' => 'وصف الإيداع مطلوب.',
        ]);

        $deposit = TreasuryDeposit::create([
            'number' => TreasuryDeposit::nextNumber(),
            'amount' => $data['amount'],
            'deposit_date' => $data['deposit_date'],
            'description' => $data['description'],
            'created_by' => auth()->id(),
        ]);

        SecureUpload::storeMany($request->file('attachments'), 'deposits/'.$deposit->id, $deposit);

        return redirect()->route('treasury.index', ['tab' => 'history'])->with('success', 'تم تسجيل الإيداع في الخزينة.');
    }

    public function destroy(TreasuryDeposit $deposit): RedirectResponse
    {
        $deposit->delete();

        return back()->with('success', 'تم حذف الإيداع.');
    }

    public function destroyAttachment(TreasuryDeposit $deposit, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable_id === $deposit->id && $attachment->attachable_type === $deposit->getMorphClass(), 404);
        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'تم حذف المرفق.');
    }

    public function downloadAttachment(TreasuryDeposit $deposit, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_id === $deposit->id && $attachment->attachable_type === $deposit->getMorphClass(), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }
}
