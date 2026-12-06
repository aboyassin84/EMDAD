<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FinancialClaim;
use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Models\TreasuryDeposit;
use App\Support\Money;
use App\Support\Period;
use App\Support\Treasury;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard', $this->payload($request));
    }

    public function print(Request $request): View
    {
        return view('dashboard-print', $this->payload($request));
    }

    private function payload(Request $request): array
    {
        $from = Period::from($request->get('from'));
        $to = Period::to($request->get('to'));

        $openInvoices = PurchaseInvoice::query()->where('payment_status', 'unpaid');
        $paidInvoices = PurchaseInvoice::query()->where('payment_status', 'paid');
        $periodInvoices = PurchaseInvoice::query()
            ->whereDate('invoice_date', '>=', $from)
            ->whereDate('invoice_date', '<=', $to);
        $issuedClaims = FinancialClaim::query()->where('status', 'issued');

        return [
            'from' => $from,
            'to' => $to,
            'itemsCount' => Item::count(),
            'itemsQty' => Money::round(PurchaseInvoiceItem::sum('quantity')),
            'categoriesCount' => Category::count(),
            'suppliersCount' => Supplier::count(),
            'projectsCount' => Project::count(),
            'invoicesCount' => PurchaseInvoice::count(),
            'openCount' => (clone $openInvoices)->count(),
            'openTotal' => Money::round((clone $openInvoices)->sum('total_cost')),
            'openProfit' => Money::round((clone $openInvoices)->sum('total_profit')),
            'paidCount' => (clone $paidInvoices)->count(),
            'paidTotal' => Money::round((clone $paidInvoices)->sum('total_cost')),
            'treasuryBalance' => Treasury::balance(),
            'depositsTotal' => Treasury::depositsTotal(),
            'periodProfit' => Money::round((clone $periodInvoices)->sum('total_profit')),
            'periodCost' => Money::round((clone $periodInvoices)->sum('total_cost')),
            'periodAfterProfit' => Money::round((clone $periodInvoices)->sum('total_after_profit')),
            'periodCount' => (clone $periodInvoices)->count(),
            'issuedClaimsCount' => (clone $issuedClaims)->count(),
            'issuedClaimsTotal' => Money::round((clone $issuedClaims)->sum('total_cost')),
            'recentInvoices' => PurchaseInvoice::with(['project', 'supplier', 'items.supplier'])
                ->latest('invoice_date')
                ->latest('id')
                ->limit(4)
                ->get(),
            'futureClaims' => PurchaseInvoice::with(['project', 'supplier', 'items.supplier'])
                ->where('payment_status', 'unpaid')
                ->latest('invoice_date')
                ->limit(4)
                ->get(),
            'followUps' => $this->followUps(),
            'pendingHandovers' => $this->pendingHandovers(),
            'recentDeposits' => TreasuryDeposit::with('creator')
                ->latest('deposit_date')
                ->latest('id')
                ->limit(4)
                ->get(),
        ];
    }

    private function followUps()
    {
        $rows = [];

        $withoutInvoice = FinancialClaim::query()
            ->where('type', 'suppliers')
            ->whereDoesntHave('purchaseInvoice')
            ->whereHas('suppliers', fn ($query) => $query->where('is_completion', false))
            ->with('project')
            ->latest('claim_date')
            ->get();

        foreach ($withoutInvoice as $claim) {
            $rows[$claim->id] = [
                'claim' => $claim,
                'issues' => [$claim->isSettled() ? 'بانتظار إدخال فاتورة الشراء' : 'صادرة — أكّد الاستلام ثم أدخل الفاتورة'],
            ];
        }

        $withGaps = FinancialClaim::query()
            ->where('type', 'suppliers')
            ->where('status', 'settled')
            ->with(['project', 'suppliers', 'attachments', 'purchaseInvoice.attachments', 'purchaseInvoice.returns', 'purchaseInvoice.items.handoverLines', 'purchaseInvoice.items.supplier', 'purchaseInvoice.handovers.attachments'])
            ->latest('settled_at')
            ->get();

        foreach ($withGaps as $claim) {
            $gaps = $claim->attachmentGaps();
            if ($claim->purchaseInvoice?->hasPendingHandover()) {
                $left = $claim->purchaseInvoice->pendingHandoverItems();
                $gaps[] = 'متبقّي محضر استلام: '.$left->count().' صنف';
            }
            if ($gaps === []) {
                continue;
            }
            $rows[$claim->id]['claim'] = $claim;
            $rows[$claim->id]['issues'] = array_values(array_unique(array_merge(
                $rows[$claim->id]['issues'] ?? [],
                $gaps
            )));
        }

        return collect($rows)->map(fn ($row) => (object) $row)->values();
    }

    private function pendingHandovers()
    {
        return PurchaseInvoice::query()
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
    }
}
