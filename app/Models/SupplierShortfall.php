<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierShortfall extends Model
{
    protected $fillable = [
        'supplier_id',
        'source_claim_id',
        'source_invoice_id',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function sourceClaim()
    {
        return $this->belongsTo(FinancialClaim::class, 'source_claim_id');
    }

    public function sourceInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'source_invoice_id');
    }

    public function completionLines()
    {
        return $this->hasMany(FinancialClaimSupplier::class);
    }
}
