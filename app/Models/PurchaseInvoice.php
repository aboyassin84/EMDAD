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
        'supplier_id',
        'notes',
        'total_cost',
        'total_profit',
        'total_after_profit',
        'profit_percent',
        'payment_status',
        'paid_at',
        'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'paid_at' => 'datetime',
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

    public function items()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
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

    public function isLocked(): bool
    {
        return $this->isPaid();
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
