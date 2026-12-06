@php
    $files = $files ?? collect();
    $supplierId = $supplierId ?? null;
    $supplierInput = $supplierInput ?? null;
    $filled = $files->isNotEmpty();
    $icon = $icon ?? 'fa-file';
@endphp
<div class="doc-slot {{ $filled ? 'is-ok' : 'is-empty' }}">
    <div class="doc-slot-head">
        <div class="d-flex align-items-start gap-2 min-w-0">
            <span class="doc-ico"><i class="fas {{ $icon }}"></i></span>
            <div class="min-w-0">
                <div class="title">{{ $title }}</div>
                <div class="hint">{{ $hint }}</div>
            </div>
        </div>
        <span class="badge {{ $filled ? 'bg-success' : 'bg-warning text-dark' }}">{{ $filled ? 'مرفوع' : 'مطلوب' }}</span>
    </div>
    <div class="doc-files">
        @forelse ($files as $attachment)
            <div class="doc-file">
                <a href="{{ route('claims.attachments.download', [$claim, $attachment]) }}">
                    @if ($attachment->isImage())
                        <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="">
                    @else
                        <i class="fas fa-file fa-2x"></i>
                    @endif
                    <div class="text-truncate">{{ $attachment->original_name }}</div>
                </a>
                <div class="d-flex flex-wrap gap-1 mt-1 justify-content-center">
                    <a href="{{ route('claims.attachments.print', [$claim, $attachment]) }}" class="btn btn-sm btn-outline-dark py-0" target="_blank">طباعة</a>
                    <form action="{{ route('claims.attachments.destroy', [$claim, $attachment]) }}" method="POST">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger py-0">حذف</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="doc-empty">لم يُرفع ملف بعد</div>
        @endforelse
    </div>
    @can('إضافة')
        <form method="POST" action="{{ route('claims.attachments.store', $claim) }}" enctype="multipart/form-data" class="doc-upload" data-confirm-title="تأكيد رفع المستند">
            @csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            @if (! empty($handoverId))
                <input type="hidden" name="invoice_handover_id" value="{{ $handoverId }}">
            @endif
            @if ($supplierId)
                <input type="file" name="supplier_files[{{ $supplierId }}][{{ $supplierInput }}][]" class="form-control" multiple accept="image/*,.pdf" required>
            @else
                <input type="file" name="attachments[]" class="form-control" multiple accept="image/*,.pdf" required>
            @endif
            <button class="btn btn-dark">رفع الملف</button>
        </form>
    @endcan
    @if (! empty($printUrl))
        <a href="{{ $printUrl }}" class="btn btn-outline-dark mt-2" target="_blank">{{ $printLabel ?? 'طباعة' }}</a>
    @endif
</div>
