<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialClaimExpense extends Model
{
    protected $fillable = [
        'financial_claim_id',
        'general_expense_id',
        'frozen_amount',
    ];

    protected $casts = [
        'frozen_amount' => 'decimal:3',
    ];

    public function claim()
    {
        return $this->belongsTo(FinancialClaim::class, 'financial_claim_id');
    }

    public function expense()
    {
        return $this->belongsTo(GeneralExpense::class, 'general_expense_id');
    }
}
