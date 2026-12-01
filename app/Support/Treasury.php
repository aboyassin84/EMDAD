<?php

namespace App\Support;

use App\Models\GeneralExpense;
use App\Models\PurchaseInvoice;
use App\Models\TreasuryDeposit;
class Treasury
{
    public static function depositsTotal(): float
    {
        return Money::round(TreasuryDeposit::query()->sum('amount'));
    }

    public static function paidInvoicesTotal(): float
    {
        return Money::round(
            PurchaseInvoice::query()->where('payment_status', 'paid')->sum('total_cost')
        );
    }

    public static function paidExpensesTotal(): float
    {
        return Money::round(
            GeneralExpense::query()->where('payment_status', 'paid')->sum('amount')
        );
    }

    public static function paidOutTotal(): float
    {
        return Money::round(self::paidInvoicesTotal() + self::paidExpensesTotal());
    }

    public static function balance(): float
    {
        return Money::round(self::depositsTotal() - self::paidOutTotal());
    }

    public static function ledger(?string $from = null, ?string $to = null): array
    {
        $from = Period::from($from);
        $to = Period::to($to);

        $rows = collect();

        foreach (TreasuryDeposit::query()->orderBy('deposit_date')->orderBy('id')->get() as $deposit) {
            $rows->push((object) [
                'date' => $deposit->deposit_date,
                'sort' => $deposit->deposit_date->format('Y-m-d').'-I-'.str_pad((string) $deposit->id, 8, '0', STR_PAD_LEFT),
                'direction' => 'in',
                'type_label' => 'وارد',
                'source' => 'إيداع',
                'number' => $deposit->number,
                'description' => $deposit->description ?: 'إيداع في الخزينة',
                'in' => Money::round($deposit->amount),
                'out' => 0.0,
            ]);
        }

        foreach (PurchaseInvoice::query()->with('supplier')->where('payment_status', 'paid')->orderBy('id')->get() as $invoice) {
            $date = $invoice->paid_at?->copy() ?? $invoice->invoice_date;
            $rows->push((object) [
                'date' => $date,
                'sort' => $date->format('Y-m-d').'-O-'.str_pad((string) $invoice->id, 8, '0', STR_PAD_LEFT),
                'direction' => 'out',
                'type_label' => 'صادر',
                'source' => 'فاتورة',
                'number' => $invoice->number,
                'description' => 'سداد فاتورة '.$invoice->number.($invoice->supplier ? ' — '.$invoice->supplier->name : ''),
                'in' => 0.0,
                'out' => Money::round($invoice->total_cost),
            ]);
        }

        foreach (GeneralExpense::query()->where('payment_status', 'paid')->orderBy('id')->get() as $expense) {
            $date = $expense->paid_at?->copy() ?? $expense->expense_date;
            $rows->push((object) [
                'date' => $date,
                'sort' => $date->format('Y-m-d').'-O-'.str_pad((string) $expense->id, 8, '0', STR_PAD_LEFT),
                'direction' => 'out',
                'type_label' => 'صادر',
                'source' => 'مصروف',
                'number' => $expense->number,
                'description' => 'صرف مصروف: '.$expense->title,
                'in' => 0.0,
                'out' => Money::round($expense->amount),
            ]);
        }

        $ordered = $rows->sortBy('sort')->values();
        $running = 0.0;
        $opening = 0.0;
        $period = collect();

        foreach ($ordered as $row) {
            $day = $row->date->toDateString();
            $running = Money::round($running + $row->in - $row->out);

            if ($day < $from) {
                $opening = $running;
                continue;
            }

            if ($day > $to) {
                continue;
            }

            $row->balance = $running;
            $period->push($row);
        }

        return [
            'from' => $from,
            'to' => $to,
            'opening' => $opening,
            'movements' => $period,
            'inTotal' => Money::round($period->sum('in')),
            'outTotal' => Money::round($period->sum('out')),
            'closing' => $period->isEmpty() ? $opening : (float) $period->last()->balance,
        ];
    }
}
