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

    public function mismatchesClaim(): bool
    {
        if (! $this->claim) {
            return false;
        }

        return Money::round((float) $this->total_cost) !== Money::round($this->claim->supplierTotal());
    }

    public function items()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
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

    public function isHandedOver(): bool
    {
        if ($this->handed_over_at) {
            return true;
        }

        $claim = $this->claim;
        if (! $claim) {
            return false;
        }

        if ($claim->relationLoaded('attachments')) {
            return $claim->attachments->contains(fn ($file) => $file->kind === 'signed_handover');
        }

        return $claim->attachments()->where('kind', 'signed_handover')->exists();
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

    public function recalculateTotals(): void
    {
        $cost = Money::round($this->items->sum('line_cost'));
        $after = Money::round($this->items->sum('line_after_profit'));
        $profit = Money::round($after - $cost);

        $this->total_cost = $cost;
        $this->total_after_profit = $after;
        $this->total_profit = $profit;
        $this->profit_percent = $cost > 0 ? Money::round(($profit / $cost) * 100) : 0;
    }
}
