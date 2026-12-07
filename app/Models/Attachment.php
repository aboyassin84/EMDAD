<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    protected $fillable = [
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'kind',
        'supplier_id',
        'financial_claim_supplier_id',
        'invoice_handover_id',
        'uploaded_by',
    ];

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function claimSupplier()
    {
        return $this->belongsTo(FinancialClaimSupplier::class, 'financial_claim_supplier_id');
    }

    public function handover()
    {
        return $this->belongsTo(InvoiceHandover::class, 'invoice_handover_id');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'invoice_copy' => 'فاتورة المورد الأصلية',
            'transfer' => 'صورة التحويل البنكي',
            'signed_handover' => 'محضر الاستلام بعد التوقيع',
            'signed_return_handover' => 'محضر استلام المرتجع بعد التوقيع',
            'original_claim' => 'المطالبة الأصلية',
            'admin_request' => 'طلب الإدارة الأصلي',
            default => 'مرفق',
        };
    }

    public function isInvoiceCopy(): bool
    {
        return $this->kind === 'invoice_copy';
    }

    public function isTransfer(): bool
    {
        return $this->kind === 'transfer';
    }

    public function isImage(): bool
    {
        if (str_starts_with(strtolower((string) $this->mime_type), 'image/')) {
            return true;
        }

        return in_array($this->extension(), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);
    }

    public function isPdf(): bool
    {
        $mime = strtolower((string) $this->mime_type);
        if (str_contains($mime, 'pdf')) {
            return true;
        }

        return $this->extension() === 'pdf';
    }

    public function publicUrl(): string
    {
        return route('attachments.preview', $this);
    }

    public function extension(): string
    {
        $known = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'pdf'];
        $fromPath = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
        if (in_array($fromPath, $known, true)) {
            return $fromPath;
        }

        return strtolower(pathinfo((string) $this->original_name, PATHINFO_EXTENSION));
    }
}
