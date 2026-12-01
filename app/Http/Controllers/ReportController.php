<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function itemProfit(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $items = Item::query()
            ->with('category')
            ->withSum(['invoiceItems as qty_sum' => function ($q) use ($from, $to) {
                $q->whereHas('invoice', fn ($invoice) => $this->applyInvoiceDate($invoice, $from, $to));
            }], 'quantity')
            ->withSum(['invoiceItems as cost_sum' => function ($q) use ($from, $to) {
                $q->whereHas('invoice', fn ($invoice) => $this->applyInvoiceDate($invoice, $from, $to));
            }], 'line_cost')
            ->withSum(['invoiceItems as profit_sum' => function ($q) use ($from, $to) {
                $q->whereHas('invoice', fn ($invoice) => $this->applyInvoiceDate($invoice, $from, $to));
            }], 'line_profit')
            ->withSum(['invoiceItems as after_sum' => function ($q) use ($from, $to) {
                $q->whereHas('invoice', fn ($invoice) => $this->applyInvoiceDate($invoice, $from, $to));
            }], 'line_after_profit')
            ->get()
            ->filter(fn ($item) => (float) $item->cost_sum > 0)
            ->map(function ($item) {
                $item->profit_percent = (float) $item->cost_sum > 0
                    ? Money::round(((float) $item->profit_sum / (float) $item->cost_sum) * 100)
                    : 0;

                return $item;
            })
            ->sortByDesc('profit_sum')
            ->values();

        return view('reports.item-profit', compact('items', 'from', 'to'));
    }

    public function invoiceProfit(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $query = PurchaseInvoice::with(['project', 'supplier'])->latest('invoice_date');
        $this->applyInvoiceDate($query, $from, $to);
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $invoices = $query->get();

        return view('reports.invoice-profit', [
            'invoices' => $invoices,
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function selected(Request $request): View
    {
        $selectedIds = array_filter((array) $request->get('invoice_ids', []));
        $all = PurchaseInvoice::with(['project', 'supplier'])->latest('invoice_date')->get();
        $selected = $selectedIds
            ? PurchaseInvoice::with(['project', 'supplier'])->whereIn('id', $selectedIds)->get()
            : collect();

        $totals = [
            'cost' => Money::round($selected->sum('total_cost')),
            'profit' => Money::round($selected->sum('total_profit')),
            'after' => Money::round($selected->sum('total_after_profit')),
        ];
        $totals['percent'] = $totals['cost'] > 0
            ? Money::round(($totals['profit'] / $totals['cost']) * 100)
            : 0;

        return view('reports.selected', compact('all', 'selected', 'selectedIds', 'totals'));
    }

    public function itemBalances(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $projectIds = array_values(array_filter((array) $request->get('project_ids', [])));

        $query = PurchaseInvoiceItem::query()
            ->select('item_id')
            ->selectRaw('SUM(quantity) as qty_sum')
            ->selectRaw('SUM(line_cost) as cost_sum')
            ->selectRaw('SUM(line_profit) as profit_sum')
            ->selectRaw('SUM(line_after_profit) as after_sum')
            ->whereHas('invoice', function ($invoice) use ($from, $to, $projectIds) {
                $this->applyInvoiceDate($invoice, $from, $to);
                if ($projectIds !== []) {
                    $invoice->whereIn('project_id', $projectIds);
                }
            })
            ->groupBy('item_id')
            ->with(['item.category']);

        $rows = $query->get()
            ->filter(fn ($row) => (float) $row->qty_sum > 0)
            ->map(function ($row) {
                $qty = (float) $row->qty_sum;
                $cost = Money::round((float) $row->cost_sum);
                $profit = Money::round((float) $row->profit_sum);
                $after = Money::round((float) $row->after_sum);
                $row->qty_sum = Money::round($qty);
                $row->cost_sum = $cost;
                $row->profit_sum = $profit;
                $row->after_sum = $after;
                $row->avg_cost = $qty > 0 ? Money::round($cost / $qty) : 0;
                $row->avg_after = $qty > 0 ? Money::round($after / $qty) : 0;

                return $row;
            })
            ->sortByDesc('cost_sum')
            ->values();

        $totals = [
            'qty' => Money::round($rows->sum('qty_sum')),
            'cost' => Money::round($rows->sum('cost_sum')),
            'profit' => Money::round($rows->sum('profit_sum')),
            'after' => Money::round($rows->sum('after_sum')),
        ];

        $projects = Project::orderBy('name')->get();
        $selectedProjects = $projectIds === []
            ? collect()
            : $projects->whereIn('id', $projectIds)->values();

        return view('reports.item-balances', compact(
            'rows', 'totals', 'projects', 'projectIds', 'selectedProjects', 'from', 'to'
        ));
    }

    public function itemBalancesPrint(Request $request): View
    {
        return view('reports.item-balances-print', $this->itemBalances($request)->getData());
    }

    public function itemPrices(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $query = PurchaseInvoiceItem::query()
            ->with(['item.category', 'invoice.supplier', 'invoice.project'])
            ->whereHas('invoice', function ($invoice) use ($from, $to, $request) {
                $this->applyInvoiceDate($invoice, $from, $to);
                if ($request->filled('project_id')) {
                    $invoice->where('project_id', $request->project_id);
                }
                if ($request->filled('supplier_id')) {
                    $invoice->where('supplier_id', $request->supplier_id);
                }
            });

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }

        $rows = $query->get()->sortByDesc(fn ($row) => optional($row->invoice?->invoice_date)->timestamp ?? 0)->values();

        return view('reports.item-prices', [
            'rows' => $rows,
            'items' => Item::orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function itemPricesPrint(Request $request): View
    {
        return view('reports.item-prices-print', $this->itemPrices($request)->getData());
    }

    public function invoices(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $query = PurchaseInvoice::with(['project', 'supplier'])->latest('invoice_date');
        $this->applyInvoiceDate($query, $from, $to);

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        return view('reports.invoices', [
            'invoices' => $query->get(),
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    private function applyInvoiceDate($query, ?string $from, ?string $to): void
    {
        if ($from) {
            $query->whereDate('invoice_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('invoice_date', '<=', $to);
        }
    }
}
