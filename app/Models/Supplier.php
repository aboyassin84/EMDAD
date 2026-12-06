<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'category_id', 'beneficiary_name', 'phone', 'bank_name', 'account_number', 'notes', 'referred_by', 'created_by'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function claimLines()
    {
        return $this->hasMany(FinancialClaimSupplier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function returns()
    {
        return $this->hasMany(SupplierReturn::class);
    }

    public function shortfalls()
    {
        return $this->hasMany(SupplierShortfall::class);
    }

    public function shortfallBalance(): float
    {
        $opened = $this->relationLoaded('shortfalls')
            ? (float) $this->shortfalls->sum('amount')
            : (float) $this->shortfalls()->sum('amount');

        if ($opened <= 0) {
            return 0.0;
        }

        $sourceClaimIds = $this->relationLoaded('shortfalls')
            ? $this->shortfalls->pluck('source_claim_id')->filter()->unique()->values()
            : $this->shortfalls()->pluck('source_claim_id')->filter()->unique()->values();

        $appliedQuery = $this->claimLines()->where('is_completion', true);
        if ($sourceClaimIds->isNotEmpty()) {
            $appliedQuery->whereNotIn('financial_claim_id', $sourceClaimIds);
        }
        $applied = (float) $appliedQuery->sum('amount');

        return round(max(0, $opened - $applied), 3);
    }

    public function openShortfall(): ?SupplierShortfall
    {
        $shortfalls = $this->relationLoaded('shortfalls')
            ? $this->shortfalls->sortBy('id')
            : $this->shortfalls()->orderBy('id')->get();

        foreach ($shortfalls as $row) {
            $used = (float) FinancialClaimSupplier::query()
                ->where('supplier_shortfall_id', $row->id)
                ->where('is_completion', true)
                ->where('financial_claim_id', '!=', $row->source_claim_id)
                ->sum('amount');
            if (round((float) $row->amount - $used, 3) > 0.0005) {
                return $row;
            }
        }

        return $shortfalls->first();
    }

    public function creditBalance(): float
    {
        $returned = $this->relationLoaded('returns')
            ? (float) $this->returns->sum('amount')
            : (float) $this->returns()->sum('amount');

        if ($returned <= 0) {
            return 0.0;
        }

        $sourceInvoiceIds = $this->relationLoaded('returns')
            ? $this->returns->pluck('purchase_invoice_id')->filter()->unique()->values()
            : $this->returns()->pluck('purchase_invoice_id')->filter()->unique()->values();

        $sourceClaimIds = $sourceInvoiceIds->isEmpty()
            ? collect()
            : PurchaseInvoice::query()
                ->whereIn('id', $sourceInvoiceIds)
                ->whereNotNull('financial_claim_id')
                ->pluck('financial_claim_id');

        $appliedQuery = $this->claimLines();
        if ($sourceClaimIds->isNotEmpty()) {
            $appliedQuery->whereNotIn('financial_claim_id', $sourceClaimIds);
        }
        $applied = (float) $appliedQuery->sum('credit_applied');

        return round(max(0, $returned - $applied), 3);
    }
}
