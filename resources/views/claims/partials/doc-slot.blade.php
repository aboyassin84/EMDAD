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
            @php
                $ext = strtolower(pathinfo((string) $attachment->original_name, PATHINFO_EXTENSION));
                $bytes = (int) $attachment->size;
                $sizeLabel = $bytes >= 1048576
                    ? number_format($bytes / 1048576, 1).' م.ب'
                    : ($bytes >= 1024 ? number_format($bytes / 1024, 0).' ك.ب' : $bytes.' بايت');
                $typeLabel = $attachment->isImage() ? 'صورة' : (strtoupper($ext ?: 'ملف'));
            @endphp
            <div class="doc-file {{ $attachment->isImage() ? 'is-image' : 'is-file' }}">
                <a class="doc-file-preview" href="{{ route('claims.attachments.download', [$claim, $attachment]) }}" title="تحميل">
                    @if ($attachment->isImage())
                        <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="">
                    @else
                        <i class="fas {{ $ext === 'pdf' ? 'fa-file-pdf' : 'fa-file' }}"></i>
                        <span>{{ $typeLabel }}</span>
                    @endif
                </a>
                <div class="doc-file-body">
                    <div class="doc-file-name" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</div>
                    <div class="doc-file-meta">{{ $typeLabel }} · {{ $sizeLabel }}</div>
                    <div class="doc-file-actions">
                        <a href="{{ route('claims.attachments.download', [$claim, $attachment]) }}" class="doc-act">تحميل</a>
                        <a href="{{ route('claims.attachments.print', [$claim, $attachment]) }}" class="doc-act" target="_blank">طباعة</a>
                        <form action="{{ route('claims.attachments.destroy', [$claim, $attachment]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button class="doc-act is-danger">حذف</button>
                        </form>
                    </div>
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
            <label class="doc-pick">
                @if ($supplierId)
                    <input type="file" name="supplier_files[{{ $supplierId }}][{{ $supplierInput }}][]" multiple accept="image/*,.pdf" required
                        onchange="this.parentNode.querySelector('.doc-pick-name').textContent = this.files.length ? [].map.call(this.files, function (f) { return f.name; }).join('، ') : 'لم يُختر ملف'">
                @else
                    <input type="file" name="attachments[]" multiple accept="image/*,.pdf" required
                        onchange="this.parentNode.querySelector('.doc-pick-name').textContent = this.files.length ? [].map.call(this.files, function (f) { return f.name; }).join('، ') : 'لم يُختر ملف'">
                @endif
                <span class="doc-pick-btn">اختيار ملف</span>
                <span class="doc-pick-name">لم يُختر ملف</span>
            </label>
            <button class="btn btn-emdad-save">رفع الملف</button>
        </form>
    @endcan
    @if (! empty($printUrl))
        <a href="{{ $printUrl }}" class="btn btn-outline-dark mt-2" target="_blank">{{ $printLabel ?? 'طباعة' }}</a>
    @endif
</div>
