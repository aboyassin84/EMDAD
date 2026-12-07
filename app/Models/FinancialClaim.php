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

    public function canUnsettle(): bool
    {
        return $this->isSettled() && ! $this->purchaseInvoice()->exists();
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

    public function originalSupplierTotal(): float
    {
        return round($this->suppliers->sum(fn ($row) => (float) $row->amount), 3);
    }

    public function goodsSupplierTotal(): float
    {
        return round($this->suppliers->reject(fn ($row) => $row->isCompletion())->sum(fn ($row) => (float) $row->amount), 3);
    }

    public function completionSupplierTotal(): float
    {
        return round($this->suppliers->filter(fn ($row) => $row->isCompletion())->sum(fn ($row) => (float) $row->amount), 3);
    }

    public function needsPurchaseInvoice(): bool
    {
        if (! $this->isSuppliers()) {
            return false;
        }

        $this->loadMissing('suppliers');

        return $this->suppliers->contains(fn ($row) => ! $row->isCompletion());
    }

    public function needsSignedHandover(): bool
    {
        return $this->needsPurchaseInvoice();
    }

    public function returnCreditTotal(): float
    {
        return round($this->suppliers->sum(fn ($row) => (float) $row->credit_applied), 3);
    }

    public function hasReturnCredit(): bool
    {
        return $this->returnCreditTotal() > 0.0005;
    }

    public function appliedReturnSources(): \Illuminate\Support\Collection
    {
        if (! $this->hasReturnCredit()) {
            return collect();
        }

        $this->loadMissing('suppliers');
        $sources = collect();

        foreach ($this->suppliers as $line) {
            $need = round((float) $line->credit_applied, 3);
            if ($need <= 0.0005) {
                continue;
            }

            $returns = SupplierReturn::query()
                ->with(['invoice', 'item'])
                ->where('supplier_id', $line->supplier_id)
                ->orderBy('id')
                ->get();

            if ($returns->isEmpty()) {
                continue;
            }

            $sourceInvoiceIds = $returns->pluck('purchase_invoice_id')->filter()->unique()->values();
            $sourceClaimIds = $sourceInvoiceIds->isEmpty()
                ? collect()
                : PurchaseInvoice::query()
                    ->whereIn('id', $sourceInvoiceIds)
                    ->whereNotNull('financial_claim_id')
                    ->pluck('financial_claim_id');

            $consumedBefore = (float) FinancialClaimSupplier::query()
                ->where('supplier_id', $line->supplier_id)
                ->where('financial_claim_id', '<', $this->id)
                ->when($sourceClaimIds->isNotEmpty(), fn ($query) => $query->whereNotIn('financial_claim_id', $sourceClaimIds))
                ->sum('credit_applied');

            $skip = max(0, $consumedBefore);

            foreach ($returns as $ret) {
                $amount = (float) $ret->amount;
                if ($amount <= 0) {
                    continue;
                }
                $available = $amount;
                if ($skip > 0) {
                    $used = min($skip, $available);
                    $available -= $used;
                    $skip -= $used;
                }
                if ($available <= 0.0005) {
                    continue;
                }
                $take = min($need, $available);
                $qty = round(((float) $ret->quantity) * ($take / $amount), 3);
                $sources->push((object) [
                    'supplier_name' => $line->supplier_name,
                    'invoice_id' => $ret->purchase_invoice_id ? (int) $ret->purchase_invoice_id : null,
                    'invoice_number' => $ret->invoice?->number ?: '—',
                    'item_name' => $ret->item?->name,
                    'quantity' => $qty,
                    'amount' => round($take, 3),
                ]);
                $need = round($need - $take, 3);
                if ($need <= 0.0005) {
                    break;
                }
            }
        }

        return $sources;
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

    public function documentsForSupplierLine($row, string $kind)
    {
        $files = $this->relationLoaded('attachments') ? $this->attachments : $this->attachments()->get();
        $byLine = $files->where('kind', $kind)->where('financial_claim_supplier_id', $row->id);
        if ($byLine->isNotEmpty()) {
            return $byLine->values();
        }

        $sameLines = $this->suppliers->where('supplier_id', $row->supplier_id)->values();
        $unassigned = $files->where('kind', $kind)
            ->where('supplier_id', $row->supplier_id)
            ->filter(fn ($file) => empty($file->financial_claim_supplier_id))
            ->values();

        if ($sameLines->count() <= 1) {
            $invoiceFiles = $this->purchaseInvoice?->attachments ?? collect();

            return $unassigned
                ->concat($invoiceFiles->where('kind', $kind)->where('supplier_id', $row->supplier_id))
                ->values();
        }

        $index = $sameLines->search(fn ($line) => (int) $line->id === (int) $row->id);
        $picked = $index === false ? null : $unassigned->get($index);

        return collect($picked ? [$picked] : []);
    }

    public function missingDocuments(): array
    {
        if (! $this->isSuppliers() || ! $this->isSettled()) {
            return ['general' => [], 'suppliers' => []];
        }

        $files = $this->relationLoaded('attachments') ? $this->attachments : $this->attachments()->get();
        $general = [];

        if ($files->where('kind', 'original_claim')->isEmpty()) {
            $general[] = 'المطالبة الأصلية';
        }
        if ($this->needsSignedHandover()) {
            $invoice = $this->purchaseInvoice;
            $batches = $invoice?->relationLoaded('handovers')
                ? $invoice->handovers
                : $invoice?->handovers()->with('attachments')->get();
            if ($batches && $batches->isNotEmpty()) {
                foreach ($batches as $batch) {
                    $hasFile = $files->where('kind', 'signed_handover')->where('invoice_handover_id', $batch->id)->isNotEmpty()
                        || $batch->hasSignedCopy();
                    if (! $hasFile) {
                        $general[] = 'المحضر الموقع — دفعة '.$batch->sequence;
                    }
                }
            } elseif ($files->where('kind', 'signed_handover')->isEmpty()) {
                $general[] = 'محضر الاستلام بعد التوقيع';
            }
        }

        if ($this->needsSignedReturnHandover($files)) {
            $general[] = 'محضر استلام المرتجع بعد التوقيع';
        }

        $suppliers = [];
        $dupCounts = $this->suppliers->groupBy('supplier_id')->map->count();
        $dupIndex = [];
        foreach ($this->suppliers as $row) {
            $sid = (int) $row->supplier_id;
            $dupIndex[$sid] = ($dupIndex[$sid] ?? 0) + 1;
            $label = $row->supplier_name;
            if (($dupCounts[$sid] ?? 1) > 1) {
                $label .= ' — فاتورة '.$dupIndex[$sid];
            }
            if ($row->description) {
                $label .= ' ('.$row->description.')';
            }
            $items = [];
            if (! $row->isCompletion() && $this->purchaseInvoice && $this->documentsForSupplierLine($row, 'invoice_copy')->isEmpty()) {
                $items[] = 'فاتورة المورد الأصلية';
            }
            if ($this->documentsForSupplierLine($row, 'transfer')->isEmpty()) {
                $items[] = $row->isCompletion() ? 'تحويل الاستكمال' : 'التحويل البنكي';
            }
            if ($items !== []) {
                $suppliers[] = [
                    'id' => $sid,
                    'line_id' => $row->id,
                    'name' => $label,
                    'gaps' => $items,
                ];
            }
        }

        return [
            'general' => array_values(array_unique($general)),
            'suppliers' => $suppliers,
        ];
    }

    public function attachmentGaps(): array
    {
        $missing = $this->missingDocuments();
        $gaps = $missing['general'];
        foreach ($missing['suppliers'] as $row) {
            foreach ($row['gaps'] as $item) {
                $gaps[] = $item.' — '.$row['name'];
            }
        }

        return array_values(array_unique($gaps));
    }

    public function needsSignedReturnHandover($files = null): bool
    {
        if (! $this->purchaseInvoice?->hasReturns()) {
            return false;
        }

        $files ??= $this->relationLoaded('attachments') ? $this->attachments : $this->attachments()->get();

        return $files->where('kind', 'signed_return_handover')->isEmpty();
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
