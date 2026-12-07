<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\FinancialClaim;
use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $totals = [
            'qty' => Money::round($items->sum('qty_sum')),
            'cost' => Money::round($items->sum('cost_sum')),
            'profit' => Money::round($items->sum('profit_sum')),
            'after' => Money::round($items->sum('after_sum')),
        ];
        $totals['percent'] = $totals['cost'] > 0
            ? Money::round(($totals['profit'] / $totals['cost']) * 100)
            : 0;

        return view('reports.item-profit', compact('items', 'from', 'to', 'totals'));
    }

    public function itemProfitPrint(Request $request): View
    {
        return view('reports.item-profit-print', $this->itemProfit($request)->getData());
    }

    public function invoiceProfit(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $query = PurchaseInvoice::with(['project', 'supplier', 'items.supplier'])->latest('invoice_date');
        $this->applyInvoiceDate($query, $from, $to);
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->forSupplier($request->supplier_id);
        }

        $invoices = $query->get();
        $totals = [
            'count' => $invoices->count(),
            'cost' => Money::round($invoices->sum('total_cost')),
            'profit' => Money::round($invoices->sum('total_profit')),
            'after' => Money::round($invoices->sum('total_after_profit')),
        ];
        $totals['percent'] = $totals['cost'] > 0
            ? Money::round(($totals['profit'] / $totals['cost']) * 100)
            : 0;

        return view('reports.invoice-profit', [
            'invoices' => $invoices,
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
        ]);
    }

    public function invoiceProfitPrint(Request $request): View
    {
        return view('reports.invoice-profit-print', $this->invoiceProfit($request)->getData());
    }

    public function selected(): RedirectResponse
    {
        return redirect()->route('reports.invoices');
    }

    public function itemBalances(Request $request): View
    {
        return view('reports.item-balances', $this->itemBalancesPayload($request));
    }

    public function itemBalancesPrint(Request $request): View
    {
        return view('reports.item-balances-print', $this->itemBalancesPayload($request));
    }

    public function itemPrices(Request $request): View
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $query = PurchaseInvoiceItem::query()
            ->with(['item.category', 'supplier', 'invoice.supplier', 'invoice.project'])
            ->whereHas('invoice', function ($invoice) use ($from, $to, $request) {
                $this->applyInvoiceDate($invoice, $from, $to);
                if ($request->filled('project_id')) {
                    $invoice->where('project_id', $request->project_id);
                }
            });

        if ($request->filled('supplier_id')) {
            $query->where(function ($inner) use ($request) {
                $inner->where('supplier_id', $request->supplier_id)
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('supplier_id', $request->supplier_id));
            });
        }

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }

        $rows = $query->get()->sortByDesc(fn ($row) => optional($row->invoice?->invoice_date)->timestamp ?? 0)->values();
        $totals = [
            'count' => $rows->count(),
            'qty' => Money::round($rows->sum('quantity')),
            'cost' => Money::round($rows->sum('line_cost')),
            'profit' => Money::round($rows->sum('line_profit')),
            'after' => Money::round($rows->sum('line_after_profit')),
        ];

        return view('reports.item-prices', [
            'rows' => $rows,
            'items' => Item::orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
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
        $query = PurchaseInvoice::with(['project', 'supplier', 'items.supplier'])->latest('invoice_date');
        $this->applyInvoiceDate($query, $from, $to);

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('supplier_id')) {
            $query->forSupplier($request->supplier_id);
        }

        $invoices = $query->get();
        $totals = [
            'count' => $invoices->count(),
            'cost' => Money::round($invoices->sum('total_cost')),
            'profit' => Money::round($invoices->sum('total_profit')),
            'after' => Money::round($invoices->sum('total_after_profit')),
        ];
        $totals['percent'] = $totals['cost'] > 0
            ? Money::round(($totals['profit'] / $totals['cost']) * 100)
            : 0;

        return view('reports.invoices', [
            'invoices' => $invoices,
            'projects' => Project::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
        ]);
    }

    public function previewAttachment(Attachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        $mime = $attachment->mime_type
            ?: ($attachment->isPdf() ? 'application/pdf' : ($attachment->isImage() ? 'image/jpeg' : 'application/octet-stream'));

        return Storage::disk('public')->response($attachment->file_path, $attachment->original_name, [
            'Content-Type' => $mime,
        ]);
    }

    public function project(Request $request): View
    {
        return view('reports.project', $this->projectPayload($request));
    }

    public function projectPrint(Request $request): View
    {
        $data = $this->projectPayload($request);
        abort_unless($data['selectedProjects']->isNotEmpty(), 404);

        return view('reports.project-print', $data);
    }

    public function projectSummaryPrint(Request $request): View
    {
        $data = $this->projectPayload($request);
        abort_unless($data['selectedProjects']->isNotEmpty(), 404);

        return view('reports.project-summary-print', $data);
    }

    private function projectPayload(Request $request): array
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $projects = Project::orderBy('name')->get();
        $ids = collect($request->input('project_ids', []))
            ->when($request->filled('project_id'), fn ($c) => $c->push($request->input('project_id')))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter();

        $selectedProjects = $projects->whereIn('id', $ids)->values();
        $project = $selectedProjects->first();
        $multiProject = $selectedProjects->count() > 1 && ! $request->filled('invoice_id');

        $invoices = collect();
        $expenseClaims = collect();
        $projectSummaries = collect();
        $totals = [
            'cost' => 0.0,
            'profit' => 0.0,
            'after' => 0.0,
            'count' => 0,
            'expenses' => 0.0,
            'expense_profit' => 0.0,
        ];

        if ($selectedProjects->isNotEmpty()) {
            $selectedProjects->load('attachments');
            $invoices = PurchaseInvoice::query()
                ->with([
                    'project.attachments',
                    'supplier',
                    'items.item.category',
                    'items.supplier',
                    'attachments.supplier',
                    'claim.attachments.supplier',
                    'claim.deposit.attachments',
                    'claim.suppliers',
                    'claim.project',
                    'claim.expenses.expense',
                    'claim.relatedClaim',
                    'claim.invoices.invoice.project',
                    'claim.invoices.invoice.items.supplier',
                ])
                ->whereIn('project_id', $ids)
                ->when($request->filled('invoice_id'), fn ($q) => $q->whereKey((int) $request->input('invoice_id')))
                ->tap(fn ($q) => $this->applyInvoiceDate($q, $from, $to))
                ->latest('invoice_date')
                ->latest('id')
                ->get();

            $expenseClaims = $request->filled('invoice_id')
                ? collect()
                : FinancialClaim::query()
                    ->with(['expenses.expense', 'project', 'relatedClaim'])
                    ->where('type', 'expenses')
                    ->whereIn('project_id', $ids)
                    ->whereDate('claim_date', '>=', $from)
                    ->whereDate('claim_date', '<=', $to)
                    ->latest('claim_date')
                    ->get();

            $projectSummaries = $selectedProjects->map(function ($row) use ($invoices, $expenseClaims) {
                $inv = $invoices->where('project_id', $row->id);
                $exp = $expenseClaims->where('project_id', $row->id);

                return (object) [
                    'project' => $row,
                    'invoices_count' => $inv->count(),
                    'purchases' => Money::round($inv->sum('total_cost')),
                    'invoice_profit' => Money::round($inv->sum('total_profit')),
                    'invoice_after' => Money::round($inv->sum('total_after_profit')),
                    'claims_count' => $exp->count(),
                    'expenses' => Money::round($exp->sum('total_cost')),
                    'expense_profit' => Money::round($exp->sum('total_profit')),
                    'expense_after' => Money::round($exp->sum('total_after_profit')),
                    'cost' => Money::round($inv->sum('total_cost') + $exp->sum('total_cost')),
                    'profit' => Money::round($inv->sum('total_profit') + $exp->sum('total_profit')),
                    'after' => Money::round($inv->sum('total_after_profit') + $exp->sum('total_after_profit')),
                ];
            })->values();

            $totals = [
                'cost' => Money::round($projectSummaries->sum('cost')),
                'profit' => Money::round($projectSummaries->sum('profit')),
                'after' => Money::round($projectSummaries->sum('after')),
                'count' => $invoices->count(),
                'expenses' => Money::round($expenseClaims->sum('total_cost')),
                'expense_profit' => Money::round($expenseClaims->sum('total_profit')),
            ];
        }

        return compact(
            'projects',
            'project',
            'selectedProjects',
            'invoices',
            'expenseClaims',
            'projectSummaries',
            'multiProject',
            'totals',
            'from',
            'to'
        );
    }

    private function itemBalancesPayload(Request $request): array
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));
        $projectIds = array_values(array_filter((array) $request->get('project_ids', [])));

        $lines = PurchaseInvoiceItem::query()
            ->with(['item.category', 'returns', 'invoice.claim.attachments'])
            ->whereHas('invoice', function ($invoice) use ($from, $to, $projectIds) {
                $this->applyInvoiceDate($invoice, $from, $to);
                if ($projectIds !== []) {
                    $invoice->whereIn('project_id', $projectIds);
                }
            })
            ->get();

        $rows = $lines
            ->groupBy('item_id')
            ->map(function ($group) {
                $qty = 0.0;
                $cost = 0.0;
                $profit = 0.0;
                $after = 0.0;
                $pending = 0.0;
                $returned = 0.0;

                foreach ($group as $line) {
                    $stock = $line->stockQuantity();
                    if ($stock <= 0) {
                        continue;
                    }

                    $ratio = (float) $line->quantity > 0 ? $stock / (float) $line->quantity : 0;
                    $qty += $stock;
                    $cost += (float) $line->line_cost * $ratio;
                    $profit += (float) $line->line_profit * $ratio;
                    $after += (float) $line->line_after_profit * $ratio;

                    if ($line->invoice?->isHandedOver()) {
                        $returned += $stock;
                    } else {
                        $pending += $stock;
                    }
                }

                if ($qty <= 0) {
                    return null;
                }

                return (object) [
                    'item' => $group->first()->item,
                    'qty_sum' => Money::round($qty),
                    'cost_sum' => Money::round($cost),
                    'profit_sum' => Money::round($profit),
                    'after_sum' => Money::round($after),
                    'avg_cost' => $qty > 0 ? Money::round($cost / $qty) : 0,
                    'avg_after' => $qty > 0 ? Money::round($after / $qty) : 0,
                    'status' => $pending > 0 && $returned > 0
                        ? 'بانتظار المحضر / مرتجع'
                        : ($returned > 0 ? 'مرتجع' : 'بانتظار المحضر'),
                ];
            })
            ->filter()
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

        return compact('rows', 'totals', 'projects', 'projectIds', 'selectedProjects', 'from', 'to');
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
