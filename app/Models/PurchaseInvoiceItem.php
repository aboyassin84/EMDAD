<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class PurchaseInvoiceItem extends Model
{
    protected $fillable = [
        'purchase_invoice_id',
        'item_id',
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
