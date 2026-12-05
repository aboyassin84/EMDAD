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
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'credit_applied' => 'decimal:3',
    ];

    public function netAmount(): float
    {
        return round(max(0, (float) $this->amount - (float) $this->credit_applied), 3);
    }

    public function claim()
    {
        return $this->belongsTo(FinancialClaim::class, 'financial_claim_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
