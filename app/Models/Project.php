<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'description', 'is_active', 'created_by'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function claims()
    {
        return $this->hasMany(FinancialClaim::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function shortName(): string
    {
        $name = trim((string) $this->name);
        $stripped = trim((string) preg_replace('/^\s*مشروع\s+/u', '', $name));

        return $stripped !== '' ? $stripped : $name;
    }

    public function worksBranchLabel(): string
    {
        return 'شعبة الأشغال - '.$this->shortName();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
