@extends('layouts.app')
@section('title', 'مستندات '.$claim->number)

@section('content')
@php
    $hasReturns = (bool) $claim->purchaseInvoice?->hasReturns();
    $slots = collect([
        $claim->attachments->where('kind', 'original_claim')->whereNull('supplier_id')->isNotEmpty(),
    ]);
    $handoverBatches = $claim->purchaseInvoice?->handovers ?? collect();
    if ($claim->needsSignedHandover()) {
        if ($handoverBatches->isNotEmpty()) {
            foreach ($handoverBatches as $batch) {
                $slots->push(
                    $claim->attachments->where('kind', 'signed_handover')->where('invoice_handover_id', $batch->id)->isNotEmpty()
                    || $batch->hasSignedCopy()
                );
            }
        } else {
            $slots->push($claim->attachments->where('kind', 'signed_handover')->whereNull('supplier_id')->isNotEmpty());
        }
    }
    if ($hasReturns) {
        $slots->push($claim->attachments->where('kind', 'signed_return_handover')->whereNull('supplier_id')->isNotEmpty());
    }
    foreach ($claim->suppliers as $row) {
        if (! $row->isCompletion()) {
            $slots->push($claim->attachments->where('supplier_id', $row->supplier_id)->where('kind', 'invoice_copy')->isNotEmpty());
        }
        $slots->push($claim->attachments->where('supplier_id', $row->supplier_id)->where('kind', 'transfer')->isNotEmpty());
    }
    $done = $slots->filter()->count();
    $total = max(1, $slots->count());
    $percent = (int) round(($done / $total) * 100);
@endphp
<div class="container-fluid page-pad docs-page">
    <div class="docs-hero mb-3">
        <div>
            <a href="{{ route('claims.documents.index') }}" class="btn btn-light btn-sm mb-2">قائمة المستندات الناقصة</a>
            <a href="{{ route('claims.show', $claim) }}" class="btn btn-outline-light btn-sm mb-2">رجوع للمطالبة</a>
            <h4 class="mb-1">مستندات مطالبة {{ $claim->number }}</h4>
            <div class="opacity-75">{{ $claim->project->name ?? '—' }} — {{ $claim->typeLabel() }} — الرفع من هذه الصفحة فقط</div>
        </div>
        <div class="docs-meter">
            <div class="k">المكتمل</div>
            <div class="v">{{ $done }} / {{ $total }}</div>
            <div class="bar"><span style="width: {{ $percent }}%"></span></div>
        </div>
        <a href="{{ route('claims.print', $claim) }}" class="btn btn-warning" target="_blank">طباعة المطالبة</a>
    </div>
    @include('partials.alerts')

    @if ($gaps !== [])
        <div class="claim-note mb-3">
            <span class="ico"><i class="fas fa-triangle-exclamation"></i></span>
            <div><strong>ناقص الآن:</strong> {{ implode('، ', $gaps) }}</div>
        </div>
    @endif

    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head">مستندات عامة</div>
        <div class="docs-grid">
            @include('claims.partials.doc-slot', [
                'title' => 'المطالبة الأصلية',
                'hint' => 'صورة المطالبة بعد اعتماد الإدارة',
                'icon' => 'fa-file-lines',
                'kind' => 'original_claim',
                'files' => $claim->attachments->where('kind', 'original_claim')->whereNull('supplier_id'),
            ])
            @if ($claim->needsSignedHandover() && $handoverBatches->isEmpty())
            @include('claims.partials.doc-slot', [
                'title' => 'المحضر بعد التوقيع',
                'hint' => 'المحضر الموقع وليس نسخة المنظومة',
                'icon' => 'fa-file-signature',
                'kind' => 'signed_handover',
                'files' => $claim->attachments->where('kind', 'signed_handover')->whereNull('supplier_id'),
            ])
            @endif
            @if ($hasReturns)
                @include('claims.partials.doc-slot', [
                    'title' => 'محضر استلام المرتجع بعد التوقيع',
                    'hint' => 'اطبع المحضر وقّعه ثم ارفع الصورة هنا — مطلوب لأن المطالبة فيها مرتجع',
                    'icon' => 'fa-rotate-left',
                    'kind' => 'signed_return_handover',
                    'files' => $claim->attachments->where('kind', 'signed_return_handover')->whereNull('supplier_id'),
                    'printUrl' => route('invoices.return-handover', $claim->purchaseInvoice),
                    'printLabel' => 'طباعة محضر المرتجع',
                ])
            @endif
        </div>
    </div>

    @if ($claim->needsSignedHandover() && $handoverBatches->isNotEmpty())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">المحاضر الموقعة حسب دفعة الاستلام</div>
            <div class="docs-grid">
                @foreach ($handoverBatches as $batch)
                    @include('claims.partials.doc-slot', [
                        'title' => 'المحضر الموقع — دفعة '.$batch->sequence,
                        'hint' => 'اطبع دفعة '.$batch->sequence.' وقّعها ثم ارفع الصورة هنا',
                        'icon' => 'fa-file-signature',
                        'kind' => 'signed_handover',
                        'handoverId' => $batch->id,
                        'files' => $claim->attachments->where('kind', 'signed_handover')->where('invoice_handover_id', $batch->id),
                        'printUrl' => route('invoices.handovers.show', [$claim->purchaseInvoice, $batch]),
                        'printLabel' => 'طباعة دفعة '.$batch->sequence,
                    ])
                @endforeach
            </div>
        </div>
    @endif

    @if ($claim->isSuppliers() && $claim->suppliers->isNotEmpty())
        @foreach ($claim->suppliers as $row)
            <div class="emdad-panel mb-3 js-supplier-docs {{ (int) ($focusSupplier ?? 0) === (int) $row->supplier_id ? 'is-doc-target' : '' }}" id="supplier-{{ $row->supplier_id }}">
                <div class="emdad-panel-head">{{ $row->supplier_name }}@if ($row->isCompletion()) — استكمال فرق سعر@endif</div>
                <div class="docs-grid">
                    @unless ($row->isCompletion())
                    @include('claims.partials.doc-slot', [
                        'title' => 'فاتورة المورد الأصلية',
                        'hint' => 'ارفع صورة أو ملف PDF للفاتورة',
                        'icon' => 'fa-file-invoice',
                        'kind' => 'invoice_copy',
                        'supplierId' => $row->supplier_id,
                        'supplierInput' => 'invoice',
                        'files' => $claim->attachments->where('supplier_id', $row->supplier_id)->where('kind', 'invoice_copy'),
                    ])
                    @else
                    @include('claims.partials.doc-slot', [
                        'title' => 'مذكرة الاستكمال',
                        'hint' => 'المذكرة أو المستند الموضّح للفرق',
                        'icon' => 'fa-file-lines',
                        'kind' => 'invoice_copy',
                        'supplierId' => $row->supplier_id,
                        'supplierInput' => 'invoice',
                        'files' => $claim->attachments->where('supplier_id', $row->supplier_id)->where('kind', 'invoice_copy'),
                    ])
                    @endunless
                    @include('claims.partials.doc-slot', [
                        'title' => 'التحويل البنكي',
                        'hint' => 'صورة التحويل الخاص بهذا المورد فقط',
                        'icon' => 'fa-building-columns',
                        'kind' => 'transfer',
                        'supplierId' => $row->supplier_id,
                        'supplierInput' => 'transfer',
                        'files' => $claim->attachments->where('supplier_id', $row->supplier_id)->where('kind', 'transfer'),
                    ])
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const params = new URLSearchParams(window.location.search);
    const sid = params.get('supplier');
    const target = sid ? document.getElementById('supplier-' + sid) : document.querySelector('.is-doc-target');
    if (!target) return;
    target.classList.add('is-doc-target');
    setTimeout(function () {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const file = target.querySelector('.doc-slot.is-empty input[type="file"]');
        if (file) file.focus();
    }, 80);
})();
</script>
@endpush
