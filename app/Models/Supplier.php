<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'category_id', 'beneficiary_name', 'phone', 'bank_name', 'account_number', 'notes', 'referred_by', 'created_by'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function claimLines()
    {
        return $this->hasMany(FinancialClaimSupplier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function returns()
    {
        return $this->hasMany(SupplierReturn::class);
    }

    public function creditBalance(): float
    {
        $returned = (float) $this->returns()->sum('amount');
        $applied = (float) $this->claimLines()->sum('credit_applied');

        return round($returned - $applied, 3);
    }
}
