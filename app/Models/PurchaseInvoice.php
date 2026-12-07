<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'invoice_date',
        'project_id',
        'financial_claim_id',
        'supplier_id',
        'notes',
        'total_cost',
        'total_profit',
        'total_after_profit',
        'profit_percent',
        'credit_applied',
        'payment_status',
        'paid_at',
        'handed_over_at',
        'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'paid_at' => 'datetime',
        'handed_over_at' => 'datetime',
        'total_cost' => 'decimal:3',
        'total_profit' => 'decimal:3',
        'total_after_profit' => 'decimal:3',
        'profit_percent' => 'decimal:3',
        'credit_applied' => 'decimal:3',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function claim()
    {
        return $this->belongsTo(FinancialClaim::class, 'financial_claim_id');
    }

    public function originalGoodsCost(): float
    {
        $this->loadMissing('items');

        return Money::round($this->items->sum(fn ($line) => (float) $line->line_cost));
    }

    public function mismatchesClaim(): bool
    {
        if (! $this->claim) {
            return false;
        }

        $this->claim->loadMissing('suppliers');
        $this->loadMissing('shortfalls');

        $expected = Money::round($this->claim->goodsSupplierTotal() + (float) $this->notableShortfalls()->sum('amount'));

        return Money::isMaterialDifference($this->originalGoodsCost(), $expected);
    }

    public function shortfalls()
    {
        return $this->hasMany(SupplierShortfall::class, 'source_invoice_id');
    }

    public function notableShortfalls()
    {
        $this->loadMissing('shortfalls');

        return $this->shortfalls->filter(fn ($row) => (float) $row->amount >= Money::IGNORE_DIFFERENCE);
    }

    public function recordSupplierShortfalls(): void
    {
        $claim = $this->claim;
        if (! $claim) {
            return;
        }

        $this->loadMissing(['items', 'claim.suppliers']);
        $this->shortfalls()->delete();

        $claimed = $claim->suppliers
            ->reject(fn ($row) => $row->isCompletion())
            ->groupBy('supplier_id')
            ->map(fn ($rows) => Money::round($rows->sum(fn ($row) => (float) $row->amount)));

        foreach ($this->items->groupBy(fn ($line) => (int) $line->supplier_id) as $supplierId => $lines) {
            if ($supplierId < 1) {
                continue;
            }
            $goods = Money::round($lines->sum(fn ($line) => (float) $line->line_cost));
            $paid = (float) ($claimed[$supplierId] ?? 0);
            $gap = Money::round($goods - $paid);
            if ($gap < Money::IGNORE_DIFFERENCE) {
                continue;
            }

            SupplierShortfall::create([
                'supplier_id' => $supplierId,
                'source_claim_id' => $claim->id,
                'source_invoice_id' => $this->id,
                'amount' => $gap,
                'notes' => 'فرق سعر حقيقي عن مبلغ المطالبة '.$claim->number,
            ]);
        }
    }

    public function items()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function returns()
    {
        return $this->hasMany(SupplierReturn::class);
    }

    public function hasReturns(): bool
    {
        if ($this->relationLoaded('returns')) {
            return $this->returns->isNotEmpty();
        }

        if (array_key_exists('returns_exists', $this->getAttributes())) {
            return (bool) $this->getAttribute('returns_exists');
        }

        return $this->returns()->exists();
    }

    public function returnedLines()
    {
        $this->loadMissing('items.item.category', 'items.returns');

        return $this->items->filter(fn ($line) => $line->returnedQuantity() > 0)->values();
    }

    public function returnAmount(): float
    {
        $this->loadMissing('returns');

        return Money::round((float) $this->returns->sum('amount'));
    }

    public function returnDetails(): \Illuminate\Support\Collection
    {
        $this->loadMissing(['returns.item', 'returns.invoiceItem.item', 'returns.supplier']);

        return $this->returns->map(function (SupplierReturn $ret) {
            return (object) [
                'item_name' => $ret->item?->name ?: $ret->invoiceItem?->item?->name ?: '—',
                'quantity' => (float) $ret->quantity,
                'amount' => (float) $ret->amount,
                'supplier_name' => $ret->supplier?->name,
            ];
        })->values();
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function generalAttachments()
    {
        return $this->attachments()->where(function ($query) {
            $query->where('kind', 'general')->orWhereNull('kind');
        })->whereNull('supplier_id');
    }

    public function supplierAttachments(?int $supplierId = null)
    {
        $query = $this->attachments()->whereNotNull('supplier_id');
        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        return $query;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function claimInvoices()
    {
        return $this->hasMany(FinancialClaimInvoice::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function handovers()
    {
        return $this->hasMany(InvoiceHandover::class)->orderBy('sequence');
    }

    public function unbatchedHandoverItems()
    {
        $this->loadMissing(['items.item', 'items.supplier', 'items.handoverLines', 'handovers']);

        return $this->items->filter(fn ($line) => $line->handoverLines->isEmpty())->values();
    }

    public function hasLegacyFullHandover(): bool
    {
        $this->loadMissing('handovers');

        return (bool) $this->handed_over_at && $this->handovers->isEmpty();
    }

    public function pendingHandoverItems()
    {
        if ($this->hasLegacyFullHandover()) {
            return collect();
        }

        return $this->unbatchedHandoverItems();
    }

    public function hasPendingHandover(): bool
    {
        return $this->pendingHandoverItems()->isNotEmpty();
    }

    public function isHandedOver(): bool
    {
        return ! $this->hasPendingHandover();
    }

    public function markHandedOver(): void
    {
        if ($this->handed_over_at) {
            return;
        }

        $this->forceFill(['handed_over_at' => now()])->save();
    }

    public function isLocked(): bool
    {
        return $this->isPaid();
    }

    public function canAmendItems(): bool
    {
        if (! $this->financial_claim_id) {
            return false;
        }

        if ($this->handed_over_at) {
            return false;
        }

        if ($this->exists && $this->handovers()->exists()) {
            return false;
        }

        if ($this->exists && $this->returns()->exists()) {
            return false;
        }

        return true;
    }

    public function scopeForSupplier($query, int|string $supplierId)
    {
        return $query->where(function ($inner) use ($supplierId) {
            $inner->where('supplier_id', $supplierId)
                ->orWhereHas('items', fn ($items) => $items->where('supplier_id', $supplierId));
        });
    }

    public function suppliersLabel(): string
    {
        $names = collect();
        if ($this->relationLoaded('items')) {
            $names = $this->items->map(fn ($line) => $line->supplier?->name)->filter();
        }
        if ($names->isEmpty() && $this->supplier) {
            return $this->supplier->name;
        }

        return $names->unique()->values()->implode('، ') ?: '—';
    }

    public static function nextNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'EMD-'.$year.'-';
        $last = static::withTrashed()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function goodsCost(): float
    {
        $this->loadMissing('items.returns');

        return Money::round($this->items->sum(fn ($line) => $line->netLineCost()));
    }

    public function applySupplierCredits(): float
    {
        $this->loadMissing(['items.returns', 'returns', 'claim.suppliers']);
        if (! $this->claim) {
            $this->credit_applied = 0;

            return 0.0;
        }
        $applied = 0.0;

        foreach ($this->items->groupBy(fn ($line) => (int) $line->supplier_id) as $supplierId => $lines) {
            if ($supplierId < 1) {
                continue;
            }
            $goods = Money::round($lines->sum(fn ($line) => $line->netLineCost()));
            if ($goods <= 0) {
                continue;
            }
            $supplier = Supplier::query()->find($supplierId);
            if (! $supplier) {
                continue;
            }
            $ownReturns = $this->relationLoaded('returns')
                ? (float) $this->returns->where('supplier_id', $supplierId)->sum('amount')
                : (float) $this->returns()->where('supplier_id', $supplierId)->sum('amount');
            $claimLine = $this->claim?->suppliers->firstWhere('supplier_id', $supplierId);
            $already = (float) ($claimLine?->credit_applied ?? 0);
            $pool = max(0, $supplier->creditBalance() - $ownReturns) + max(0, $already - $ownReturns);
            $apply = min($pool, $goods);
            $applied += $apply;
            $claimLine?->update(['credit_applied' => $apply]);
        }

        $this->credit_applied = Money::round($applied);

        return (float) $this->credit_applied;
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing('items.returns');
        $cost = $this->goodsCost();
        $after = Money::round($this->items->sum(fn ($line) => $line->netLineAfter()));
        $profit = Money::round($after - $cost);
        $credit = min((float) $this->credit_applied, $cost);

        $this->total_cost = Money::round($cost - $credit);
        $this->total_after_profit = Money::round(max(0, $after - $credit));
        $this->total_profit = $profit;
        $this->profit_percent = $cost > 0 ? Money::round(($profit / $cost) * 100) : 0;
    }
}
