<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class PurchaseInvoiceItem extends Model
{
    protected $fillable = [
        'purchase_invoice_id',
        'item_id',
        'supplier_id',
        'quantity',
        'unit_cost',
        'profit_percent',
        'unit_after_profit',
        'line_cost',
        'line_profit',
        'line_after_profit',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:3',
        'profit_percent' => 'decimal:3',
        'unit_after_profit' => 'decimal:3',
        'line_cost' => 'decimal:3',
        'line_profit' => 'decimal:3',
        'line_after_profit' => 'decimal:3',
    ];

    public function invoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function returns()
    {
        return $this->hasMany(SupplierReturn::class, 'purchase_invoice_item_id');
    }

    public function handoverLines()
    {
        return $this->hasMany(InvoiceHandoverItem::class, 'purchase_invoice_item_id');
    }

    public function isDelivered(): bool
    {
        if ($this->relationLoaded('handoverLines') && $this->handoverLines->isNotEmpty()) {
            return true;
        }

        if (! $this->relationLoaded('handoverLines') && $this->handoverLines()->exists()) {
            return true;
        }

        $invoice = $this->invoice;
        if (! $invoice) {
            return false;
        }

        if ($invoice->relationLoaded('handovers') && $invoice->handovers->isNotEmpty()) {
            return false;
        }

        return (bool) $invoice->handed_over_at;
    }

    public function returnedQuantity(): float
    {
        if ($this->relationLoaded('returns')) {
            return (float) $this->returns->sum('quantity');
        }

        return (float) $this->returns()->sum('quantity');
    }

    public function remainingQuantity(): float
    {
        return max(0, (float) $this->quantity - $this->returnedQuantity());
    }

    public function netLineCost(): float
    {
        return Money::round($this->remainingQuantity() * (float) $this->unit_cost);
    }

    public function netLineAfter(): float
    {
        return Money::round($this->remainingQuantity() * (float) $this->unit_after_profit);
    }

    public function netLineProfit(): float
    {
        return Money::round($this->netLineAfter() - $this->netLineCost());
    }

    public function stockQuantity(): float
    {
        $returned = $this->relationLoaded('returns')
            ? (float) $this->returns->sum('quantity')
            : $this->returnedQuantity();

        if ($this->isDelivered()) {
            return max(0, $returned);
        }

        return max(0, (float) $this->quantity - $returned);
    }

    public function stockStatus(): string
    {
        if ($this->isDelivered()) {
            return 'مرتجع';
        }

        return 'بانتظار المحضر';
    }

    public function supplierName(): string
    {
        return $this->supplier?->name ?? $this->invoice?->supplier?->name ?? '—';
    }

    public static function compute(float $qty, float $unitCost, float $profitPercent): array
    {
        $qty = Money::round($qty);
        $unitCost = Money::round($unitCost);
        $profitPercent = Money::round($profitPercent);
        $unitAfter = Money::round($unitCost * (1 + ($profitPercent / 100)));
        $lineCost = Money::round($qty * $unitCost);
        $lineAfter = Money::round($qty * $unitAfter);
        $lineProfit = Money::round($lineAfter - $lineCost);

        return [
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'profit_percent' => $profitPercent,
            'unit_after_profit' => $unitAfter,
            'line_cost' => $lineCost,
            'line_profit' => $lineProfit,
            'line_after_profit' => $lineAfter,
        ];
    }
}
