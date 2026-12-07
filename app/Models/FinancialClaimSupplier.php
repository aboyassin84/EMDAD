<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialClaimSupplier extends Model
{
    protected $fillable = [
        'financial_claim_id',
        'supplier_id',
        'supplier_name',
        'beneficiary_name',
        'bank_name',
        'account_number',
        'description',
        'amount',
        'credit_applied',
        'is_completion',
        'supplier_shortfall_id',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'credit_applied' => 'decimal:3',
        'is_completion' => 'boolean',
    ];

    public function netAmount(): float
    {
        return round(max(0, (float) $this->amount - (float) $this->credit_applied), 3);
    }

    public function isCompletion(): bool
    {
        return (bool) $this->is_completion;
    }

    public function claim()
    {
        return $this->belongsTo(FinancialClaim::class, 'financial_claim_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function shortfall()
    {
        return $this->belongsTo(SupplierShortfall::class, 'supplier_shortfall_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'financial_claim_supplier_id');
    }
}
