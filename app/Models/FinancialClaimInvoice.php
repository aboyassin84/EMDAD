<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialClaimInvoice extends Model
{
    protected $fillable = [
        'financial_claim_id',
        'purchase_invoice_id',
        'frozen_total_cost',
        'frozen_total_profit',
        'frozen_total_after_profit',
    ];

    protected $casts = [
        'frozen_total_cost' => 'decimal:3',
        'frozen_total_profit' => 'decimal:3',
        'frozen_total_after_profit' => 'decimal:3',
    ];

    public function claim()
    {
        return $this->belongsTo(FinancialClaim::class, 'financial_claim_id');
    }

    public function invoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }
}
