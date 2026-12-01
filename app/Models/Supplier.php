<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'phone', 'notes', 'created_by'];

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }
}
