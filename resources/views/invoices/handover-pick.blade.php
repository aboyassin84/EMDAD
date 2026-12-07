@extends('layouts.app')
@section('title', 'محضر تسليم '.$invoice->number)

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">محضر التسليم — {{ $invoice->number }}</h4>
        <a href="{{ route('invoices.handovers.pending') }}" class="btn btn-outline-light btn-sm">الفواتير المتبقّي استلامها</a>
    </div>
    @include('partials.alerts')

    @if ($pending->isNotEmpty())
        <a href="{{ route('invoices.handover.all', $invoice) }}" class="btn btn-warning w-100 mb-3 fw-bold py-2" target="_blank">طباعة الكل — المحدد وغير المحدد</a>
    @endif

    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head">المحاضر السابقة</div>
        <div class="p-3">
            @if ($invoice->handovers->isEmpty())
                @if ($invoice->hasLegacyFullHandover())
                    <div class="alert alert-warning fw-bold mb-0">
                        هذه فاتورة قبل نظام المحاضر بالدفعات. النظام اعتبرها مستلمة كلها لأن فتح/طباعة المحضر القديم كان يطبع كل الأصناف دفعة واحدة، من غير تحديد مورد أو صنف.
                        حدّد الآن ما استُلم فعلاً؛ الباقي يبقى لمتابعة الاستلام.
                    </div>
                @else
                    <div class="text-muted">لم يُطبع محضر بعد. حدّد الموردين أو الأصناف المستلمة الآن.</div>
                @endif
            @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($invoice->handovers as $row)
                        <a class="btn btn-outline-dark" href="{{ route('invoices.handovers.show', [$invoice, $row]) }}" target="_blank">
                            {{ $row->label() }} — {{ $row->items->count() }} بند
                            <span class="text-muted">({{ optional($row->printed_at)->format('Y-m-d') }})</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($pending->isEmpty())
        <div class="alert alert-success fw-bold">تم استلام كل أصناف هذه الفاتورة. يمكنك إعادة طباعة أي محضر سابق من الأعلى.</div>
    @else
        <form method="POST" action="{{ route('invoices.handovers.store', $invoice) }}" id="handoverPickForm">
            @csrf
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head d-flex justify-content-between align-items-center">
                    <span>الأصناف المتبقّية ({{ $pending->count() }})</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-light" id="hoSelectAll">تحديد الكل</button>
                        <button type="button" class="btn btn-sm btn-outline-light" id="hoClearAll">إلغاء التحديد</button>
                    </div>
                </div>
                <div class="p-3">
                    <p class="mb-3">علّم على الموردين أو الأصناف التي تُسلَّم الآن. الباقي يظهر في محضر لاحق وفي متابعة الاستلام.</p>
                    @foreach ($groups as $supplierId => $lines)
                        @php $supplierName = $lines->first()->supplierName(); @endphp
                        <div class="border rounded mb-3 p-3 ho-supplier" data-supplier="{{ $supplierId }}">
                            <label class="form-check fw-bold fs-5 mb-2">
                                <input type="checkbox" class="form-check-input ho-supplier-check">
                                <span>{{ $supplierName }} — {{ $lines->count() }} صنف</span>
                            </label>
                            <div class="table-responsive">
                                <table class="table table-bordered text-center align-middle mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th style="width:70px">اختيار</th>
                                            <th>الصنف</th>
                                            <th style="width:120px">الكمية</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($lines as $line)
                                            <tr>
                                                <td>
                                                    <input type="checkbox" class="form-check-input ho-item" name="item_ids[]" value="{{ $line->id }}">
                                                </td>
                                                <td class="text-start">{{ $line->item->name ?? '—' }}</td>
                                                <td>{{ \App\Support\Money::format($line->quantity) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <button class="btn btn-primary w-100 py-3 fw-bold fs-5">طباعة محضر بالمحدد</button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    function syncSupplier(box) {
        const wrap = box.closest('.ho-supplier');
        const items = wrap.querySelectorAll('.ho-item');
        const checked = [].filter.call(items, function (el) { return el.checked; }).length;
        box.checked = items.length > 0 && checked === items.length;
        box.indeterminate = checked > 0 && checked < items.length;
    }
    document.querySelectorAll('.ho-supplier').forEach(function (wrap) {
        const sup = wrap.querySelector('.ho-supplier-check');
        wrap.querySelectorAll('.ho-item').forEach(function (item) {
            item.addEventListener('change', function () { syncSupplier(sup); });
        });
        sup.addEventListener('change', function () {
            wrap.querySelectorAll('.ho-item').forEach(function (item) { item.checked = sup.checked; });
        });
    });
    document.getElementById('hoSelectAll')?.addEventListener('click', function () {
        document.querySelectorAll('.ho-item, .ho-supplier-check').forEach(function (el) {
            el.checked = true;
            el.indeterminate = false;
        });
    });
    document.getElementById('hoClearAll')?.addEventListener('click', function () {
        document.querySelectorAll('.ho-item, .ho-supplier-check').forEach(function (el) {
            el.checked = false;
            el.indeterminate = false;
        });
    });
})();
</script>
@endpush
