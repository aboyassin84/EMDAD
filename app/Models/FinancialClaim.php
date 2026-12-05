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
        'project_id',
        'related_claim_id',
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

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function suppliers()
    {
        return $this->hasMany(FinancialClaimSupplier::class);
    }

    public function purchaseInvoice()
    {
        return $this->hasOne(PurchaseInvoice::class);
    }

    public function relatedClaim()
    {
        return $this->belongsTo(self::class, 'related_claim_id');
    }

    public function canMutate(): bool
    {
        return ! $this->isSettled() && ! $this->purchaseInvoice()->exists();
    }

    public function canDelete(): bool
    {
        return $this->canMutate();
    }

    public function canEditSuppliers(): bool
    {
        return $this->isSuppliers() && $this->canMutate();
    }

    public function canAddSuppliers(): bool
    {
        return $this->canEditSuppliers();
    }

    public function canEditExpenses(): bool
    {
        return ($this->isSuppliers() || $this->isExpenses()) && $this->canMutate();
    }

    public function supplierTotal(): float
    {
        return round($this->suppliers->sum(fn ($row) => $row->netAmount()), 3);
    }

    public function expenseTotal(): float
    {
        return round((float) $this->expenses->sum('frozen_amount'), 3);
    }

    public function refreshTotals(): void
    {
        $this->load(['suppliers', 'expenses']);
        $cost = round($this->supplierTotal() + $this->expenseTotal(), 3);
        $profit = round((float) $this->expenses->sum('frozen_profit'), 3);

        $this->update([
            'total_cost' => $cost,
            'total_profit' => $profit,
            'total_after_profit' => round($cost + $profit, 3),
        ]);
    }

    public function attachmentGaps(): array
    {
        if (! $this->isSuppliers() || ! $this->isSettled()) {
            return [];
        }

        $files = $this->relationLoaded('attachments') ? $this->attachments : $this->attachments()->get();
        $invoiceFiles = $this->purchaseInvoice?->attachments ?? collect();
        $all = $files->concat($invoiceFiles);
        $gaps = [];

        if ($files->where('kind', 'original_claim')->isEmpty()) {
            $gaps[] = 'المطالبة الأصلية';
        }
        if ($files->where('kind', 'signed_handover')->isEmpty()) {
            $gaps[] = 'محضر الاستلام بعد التوقيع';
        }

        if ($this->purchaseInvoice) {
            foreach ($this->suppliers as $row) {
                $sid = (int) $row->supplier_id;
                $name = $row->supplier_name;
                if ($all->where('supplier_id', $sid)->where('kind', 'invoice_copy')->isEmpty()) {
                    $gaps[] = 'فاتورة المورد '.$name;
                }
                if ($all->where('supplier_id', $sid)->where('kind', 'transfer')->isEmpty()) {
                    $gaps[] = 'تحويل المورد '.$name;
                }
            }
        }

        return array_values(array_unique($gaps));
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

    public function isSuppliers(): bool
    {
        return $this->type === 'suppliers';
    }

    public function isInvoices(): bool
    {
        return $this->type === 'invoices';
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'funding' => 'تمويل',
            'expenses' => 'مصروفات',
            'suppliers' => 'موردين',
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
