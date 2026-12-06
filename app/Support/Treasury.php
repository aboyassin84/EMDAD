<?php

namespace App\Support;

use App\Models\GeneralExpense;
use App\Models\PurchaseInvoice;
use App\Models\TreasuryDeposit;
use Illuminate\Support\Carbon;

class Treasury
{
    public static function depositsTotal(): float
    {
        return Money::round(
            TreasuryDeposit::query()
                ->where(function ($query) {
                    $query->whereDoesntHave('claim')
                        ->orWhereHas('claim', fn ($claim) => $claim->where('type', 'funding'));
                })
                ->sum('amount')
        );
    }

    public static function paidInvoicesTotal(): float
    {
        return Money::round(
            PurchaseInvoice::query()
                ->where('payment_status', 'paid')
                ->where(function ($query) {
                    $query->whereNull('financial_claim_id')
                        ->orWhereHas('claim', fn ($claim) => $claim->where('type', '!=', 'suppliers'));
                })
                ->sum('total_cost')
        );
    }

    public static function paidExpensesTotal(): float
    {
        return Money::round(
            GeneralExpense::query()
                ->where('payment_status', 'paid')
                ->whereDoesntHave('claimExpenses')
                ->sum('amount')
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

        foreach (TreasuryDeposit::query()->with(['claim.project', 'claim.purchaseInvoice'])->orderBy('deposit_date')->orderBy('id')->get() as $deposit) {
            $claim = $deposit->claim;
            $date = $deposit->deposit_date;
            $project = $claim?->project?->name ?? '—';
            $amount = (float) ($claim?->received_amount ?: $deposit->amount);
            $source = $claim ? 'مطالبة '.$claim->typeLabel() : 'إيداع خزينة';
            $number = $claim?->number ?: $deposit->number;

            $pair = str_pad((string) $deposit->id, 8, '0', STR_PAD_LEFT);

            if (! $claim) {
                $rows->push(self::row($date, $pair.'-1', 'in', 'وارد', $source, $number, $deposit->description ?: 'إضافة مبلغ للخزينة', $amount, 0, $project));
                continue;
            }

            if (! $claim->isFunding()) {
                continue;
            }

            $rows->push(self::row($date, $pair.'-1', 'in', 'وارد', $source, $number, 'وارد تمويل '.$claim->number.' — '.$project, $amount, 0, $project));
        }

        foreach (PurchaseInvoice::query()
            ->with(['project', 'supplier', 'items.supplier'])
            ->where('payment_status', 'paid')
            ->whereNull('financial_claim_id')
            ->whereDoesntHave('claimInvoices')
            ->orderBy('id')
            ->get() as $invoice) {
            $date = $invoice->paid_at?->copy() ?? $invoice->invoice_date;
            $project = $invoice->project->name ?? '—';
            $rows->push(self::row(
                $date,
                'Z'.str_pad((string) $invoice->id, 8, '0', STR_PAD_LEFT).'-2',
                'out',
                'صادر',
                'فاتورة',
                $invoice->number,
                'سداد فاتورة '.$invoice->number.($invoice->suppliersLabel() !== '—' ? ' — '.$invoice->suppliersLabel() : ''),
                0,
                (float) $invoice->total_cost,
                $project
            ));
        }

        foreach (GeneralExpense::query()
            ->where('payment_status', 'paid')
            ->whereDoesntHave('claimExpenses')
            ->orderBy('id')
            ->get() as $expense) {
            $date = $expense->paid_at?->copy() ?? $expense->expense_date;
            $rows->push(self::row(
                $date,
                'Z'.str_pad((string) $expense->id, 8, '0', STR_PAD_LEFT).'-2',
                'out',
                'صادر',
                'مصروف مباشر',
                $expense->number,
                'صرف مصروف مباشر: '.$expense->title,
                0,
                (float) $expense->amount,
                '—'
            ));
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

    private static function row($date, string $seq, string $direction, string $typeLabel, string $source, string $number, string $description, float $in, float $out, string $project): object
    {
        $day = $date instanceof Carbon ? $date->format('Y-m-d') : (string) $date;

        return (object) [
            'date' => $date instanceof Carbon ? $date : Carbon::parse($date),
            'sort' => $day.'-'.$seq,
            'direction' => $direction,
            'type_label' => $typeLabel,
            'source' => $source,
            'number' => $number,
            'description' => $description,
            'project' => $project,
            'in' => Money::round($in),
            'out' => Money::round($out),
        ];
    }
}
