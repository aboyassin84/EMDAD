<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneralExpense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'expense_date',
        'title',
        'amount',
        'notes',
        'beneficiary_name',
        'bank_name',
        'account_number',
        'payment_status',
        'paid_at',
        'created_by',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'paid_at' => 'datetime',
        'amount' => 'decimal:3',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function claimExpenses()
    {
        return $this->hasMany(FinancialClaimExpense::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function markPaid(): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function markUnpaid(): void
    {
        $this->update([
            'payment_status' => 'unpaid',
            'paid_at' => null,
        ]);
    }

    public static function nextNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'EXP-'.$year.'-';
        $last = static::withTrashed()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
