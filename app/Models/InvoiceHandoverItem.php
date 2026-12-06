<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceHandoverItem extends Model
{
    protected $fillable = [
        'invoice_handover_id',
        'purchase_invoice_item_id',
    ];

    public function handover()
    {
        return $this->belongsTo(InvoiceHandover::class, 'invoice_handover_id');
    }

    public function invoiceItem()
    {
        return $this->belongsTo(PurchaseInvoiceItem::class, 'purchase_invoice_item_id');
    }
}
