<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TreasuryDeposit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'amount',
        'deposit_date',
        'description',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'deposit_date' => 'date',
    ];

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function claim()
    {
        return $this->hasOne(FinancialClaim::class, 'treasury_deposit_id');
    }

    public static function nextNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'DEP-'.$year.'-';
        $last = static::withTrashed()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
