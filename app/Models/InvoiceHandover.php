<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceHandover extends Model
{
    protected $fillable = [
        'purchase_invoice_id',
        'sequence',
        'printed_at',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'printed_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function lines()
    {
        return $this->hasMany(InvoiceHandoverItem::class);
    }

    public function items()
    {
        return $this->belongsToMany(
            PurchaseInvoiceItem::class,
            'invoice_handover_items',
            'invoice_handover_id',
            'purchase_invoice_item_id'
        )->withTimestamps();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function signedFiles()
    {
        return $this->attachments()->where('kind', 'signed_handover');
    }

    public function hasSignedCopy(): bool
    {
        if ($this->relationLoaded('attachments')) {
            return $this->attachments->where('kind', 'signed_handover')->isNotEmpty();
        }

        return $this->signedFiles()->exists();
    }

    public function label(): string
    {
        return 'محضر '.$this->sequence;
    }
}
