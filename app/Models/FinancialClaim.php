<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialClaim extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'type',
        'claim_date',
        'notes',
        'status',
        'total_cost',
        'total_profit',
        'total_after_profit',
        'settled_at',
        'received_amount',
        'treasury_deposit_id',
        'created_by',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'settled_at' => 'datetime',
        'total_cost' => 'decimal:3',
        'total_profit' => 'decimal:3',
        'total_after_profit' => 'decimal:3',
        'received_amount' => 'decimal:3',
    ];

    public function invoices()
    {
        return $this->hasMany(FinancialClaimInvoice::class);
    }

    public function expenses()
    {
        return $this->hasMany(FinancialClaimExpense::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deposit()
    {
        return $this->belongsTo(TreasuryDeposit::class, 'treasury_deposit_id');
    }

    public function isSettled(): bool
    {
        return $this->status === 'settled';
    }

    public function isFunding(): bool
    {
        return $this->type === 'funding';
    }

    public function isExpenses(): bool
    {
        return $this->type === 'expenses';
    }

    public function isInvoices(): bool
    {
        return ! $this->isFunding() && ! $this->isExpenses();
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'funding' => 'تمويل',
            'expenses' => 'مصروفات',
            default => 'فواتير',
        };
    }

    public static function nextNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'CLM-'.$year.'-';
        $last = static::withTrashed()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
