@extends('layouts.app')
@section('title', isset($invoice) ? 'تعديل فاتورة' : 'إصدار فاتورة شراء')

@section('content')
@php
    $editing = isset($invoice);
    $existingLines = old('lines');
    if (! is_array($existingLines)) {
        $existingLines = $editing
            ? $invoice->items->map(fn ($line) => [
                'item_id' => $line->item_id,
                'quantity' => (float) $line->quantity,
                'unit_cost' => (float) $line->unit_cost,
                'profit_percent' => (float) $line->profit_percent,
            ])->values()->all()
            : [];
    }
    $lastPurchases = $lastPurchases ?? [];
    $headerReady = $editing || (old('project_id') && old('supplier_id'));
@endphp
<div class="container-fluid p-3 invoice-form-page">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">{{ $editing ? 'تعديل '.$invoice->number : 'إصدار فاتورة شراء' }}</h4>
        <span class="stat-chip">{{ $editing ? 'فاتورة غير مسددة قابلة للتعديل' : 'فاتورة جديدة' }}</span>
    </div>
    @include('partials.alerts')

    <form method="POST" action="{{ $editing ? route('invoices.update', $invoice) : route('invoices.store') }}" enctype="multipart/form-data" id="invoiceForm" data-confirm-title="تأكيد حفظ الفاتورة">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head"><i class="fas fa-sliders me-1"></i> بيانات الفاتورة</div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">التاريخ</label>
                        <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $editing ? $invoice->invoice_date->format('Y-m-d') : now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">المشروع</label>
                        <select name="project_id" id="projectSelect" class="form-select" required>
                            <option value="">اختر المشروع</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected(old('project_id', $editing ? $invoice->project_id : '') == $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold">المورد</label>
                        <div class="input-group">
                            <select name="supplier_id" id="supplierSelect" class="form-select" required>
                                <option value="">اختر المورد</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', $editing ? $invoice->supplier_id : '') == $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickSupplierModal">مورد جديد</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="supplierPurchases" class="emdad-panel mb-3 d-none">
            <div class="emdad-panel-head d-flex justify-content-between align-items-center">
                <span><i class="fas fa-truck me-1"></i> مشتريات المورد المحدد</span>
                <span class="small" id="supplierPurchasesMeta"></span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered text-center mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>الصنف</th>
                            <th>الكمية</th>
                            <th>الإجمالي الأصلي</th>
                            <th>بعد الربح</th>
                            <th>مرات الشراء</th>
                        </tr>
                    </thead>
                    <tbody id="supplierPurchasesBody"></tbody>
                </table>
            </div>
        </div>

        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-1"></i> أصناف الفاتورة</span>
                <span class="small">الكمية × السعر الأصلي ثم نسبة الربح</span>
            </div>
            <div class="p-3 pb-0">
                <div class="lines-lock-note {{ $headerReady ? 'd-none' : '' }}" id="linesLockNote">
                    اختر المشروع والمورد أولاً حتى تتمكن من إضافة الأصناف.
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle invoice-lines-table {{ $headerReady ? '' : 'is-locked' }}" id="linesTable">
                    <thead class="table-dark">
                        <tr>
                            <th style="min-width:240px">الصنف</th>
                            <th style="min-width:110px">الكمية</th>
                            <th style="min-width:130px">السعر الأصلي</th>
                            <th style="min-width:120px">نسبة الربح %</th>
                            <th style="min-width:130px">السعر بعد الربح</th>
                            <th style="min-width:130px">الإجمالي الأصلي</th>
                            <th style="min-width:140px">إجمالي بعد الربح</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="linesBody"></tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-success" id="addLineBtn" {{ $headerReady ? '' : 'disabled' }}><i class="fas fa-plus"></i> إضافة صنف</button>
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickItemModal"><i class="fas fa-box"></i> صنف جديد للسجل</button>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="invoice-sum-card original">
                    <div class="label">الإجمالي الأصلي</div>
                    <div class="value" id="sumCost">0.000</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="invoice-sum-card profit">
                    <div class="label">قيمة الربح</div>
                    <div class="value" id="sumProfit">0.000</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="invoice-sum-card after">
                    <div class="label">الإجمالي بعد الأرباح</div>
                    <div class="value" id="sumAfter">0.000</div>
                </div>
            </div>
        </div>

        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head"><i class="fas fa-paperclip me-1"></i> ملاحظات ومرفقات</div>
            <div class="p-3">
                <div class="mb-3">
                    <label class="form-label fw-bold">ملاحظات</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $editing ? $invoice->notes : '') }}</textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold">صور / مرفقات الفاتورة</label>
                    <input type="file" name="attachments[]" class="form-control" multiple accept="image/*,.pdf">
                </div>
            </div>
        </div>

        @if ($editing && $invoice->attachments->count())
            <div class="row g-2 mb-3">
                @foreach ($invoice->attachments as $attachment)
                    <div class="col-md-2">
                        <div class="border rounded p-2 text-center">
                            @if ($attachment->isImage())
                                <img src="{{ asset('storage/'.$attachment->file_path) }}" class="img-fluid mb-1" alt="">
                            @endif
                            <div class="small text-truncate">{{ $attachment->original_name }}</div>
                            <form action="{{ route('invoices.attachments.destroy', [$invoice, $attachment]) }}" method="POST">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger mt-1">حذف</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <button class="btn btn-primary w-100 py-3 fw-bold fs-5">{{ $editing ? 'حفظ تعديلات الفاتورة' : 'إصدار الفاتورة' }}</button>
    </form>
</div>

@include('partials.quick-modals')

<template id="lineTemplate">
    <tr class="invoice-line">
        <td>
            <select name="lines[__i__][item_id]" class="form-select item-select" required>
                <option value="">اختر الصنف</option>
                @foreach ($items as $item)
                    @php $last = $lastPurchases[$item->id] ?? null; @endphp
                    <option value="{{ $item->id }}"
                            data-profit="{{ $item->default_profit_percent }}"
                            data-unit="{{ $item->unit }}"
                            data-last-cost="{{ $last['unit_cost'] ?? '' }}"
                            data-last-profit="{{ $last['profit_percent'] ?? '' }}"
                            data-last-date="{{ $last['invoice_date'] ?? '' }}"
                            data-last-invoice="{{ $last['number'] ?? '' }}">{{ $item->name }} — {{ $item->category->name ?? '' }}</option>
                @endforeach
            </select>
            <div class="item-hint small text-muted text-start mt-1"></div>
        </td>
        <td><input type="number" step="0.001" min="0.001" name="lines[__i__][quantity]" class="form-control qty" value="1" required></td>
        <td><input type="number" step="0.001" min="0" name="lines[__i__][unit_cost]" class="form-control cost" value="0" required></td>
        <td><input type="number" step="0.001" min="0" name="lines[__i__][profit_percent]" class="form-control profit" value="0" required></td>
        <td><input type="text" class="form-control unit-after" readonly></td>
        <td><input type="text" class="form-control line-cost" readonly></td>
        <td><input type="text" class="form-control line-after" readonly></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-line">حذف</button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(function () {
    let idx = 0;
    const body = document.getElementById('linesBody');
    const tpl = document.getElementById('lineTemplate').innerHTML;
    const existing = @json($existingLines);
    const supplierPurchasesUrl = @json(url('/suppliers'));

    function money(n) { return (Math.round(n * 1000) / 1000).toFixed(3); }

    function recalcRow(row) {
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const percent = parseFloat(row.querySelector('.profit').value) || 0;
        const unitAfter = cost * (1 + percent / 100);
        row.querySelector('.unit-after').value = money(unitAfter);
        row.querySelector('.line-cost').value = money(qty * cost);
        row.querySelector('.line-after').value = money(qty * unitAfter);
        recalcTotals();
    }

    function recalcTotals() {
        let cost = 0, after = 0;
        document.querySelectorAll('.invoice-line').forEach(function (row) {
            cost += parseFloat(row.querySelector('.line-cost').value) || 0;
            after += parseFloat(row.querySelector('.line-after').value) || 0;
        });
        document.getElementById('sumCost').textContent = money(cost);
        document.getElementById('sumAfter').textContent = money(after);
        document.getElementById('sumProfit').textContent = money(after - cost);
    }

    function bindRow(row) {
        row.querySelectorAll('.qty, .cost, .profit').forEach(function (el) {
            el.addEventListener('input', function () { recalcRow(row); });
        });
        function onItemChange() {
            if (row.dataset.skipAuto === '1') return;
            applyItemDefaults(row);
        }
        row.querySelector('.item-select').addEventListener('change', onItemChange);
        if (window.jQuery) {
            jQuery(row.querySelector('.item-select')).on('change', onItemChange);
        }
        row.querySelector('.remove-line').addEventListener('click', function () {
            row.remove();
            recalcTotals();
        });
        if (window.enhanceSelects) window.enhanceSelects(row);
        recalcRow(row);
    }

    window.addInvoiceLine = function (preset) {
        const html = tpl.replaceAll('__i__', idx++);
        body.insertAdjacentHTML('beforeend', html);
        const row = body.lastElementChild;
        if (preset) {
            row.dataset.skipAuto = '1';
            const select = row.querySelector('.item-select');
            select.value = preset.item_id;
            row.querySelector('.qty').value = preset.quantity;
            row.querySelector('.cost').value = preset.unit_cost;
            row.querySelector('.profit').value = preset.profit_percent;
        }
        bindRow(row);
        applyItemHint(row);
        setTimeout(function () { delete row.dataset.skipAuto; }, 0);
        return row;
    };

    function applyItemDefaults(row) {
        const select = row.querySelector('.item-select');
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) {
            row.querySelector('.item-hint').innerHTML = '';
            return;
        }
        if (opt.dataset.lastCost) {
            row.querySelector('.cost').value = opt.dataset.lastCost;
            row.querySelector('.profit').value = opt.dataset.lastProfit || opt.dataset.profit || 0;
        } else {
            row.querySelector('.profit').value = opt.dataset.profit || 0;
        }
        applyItemHint(row);
        recalcRow(row);
    }

    function applyItemHint(row) {
        const select = row.querySelector('.item-select');
        const opt = select.options[select.selectedIndex];
        const hint = row.querySelector('.item-hint');
        if (!opt || !opt.value) {
            hint.innerHTML = '';
            return;
        }
        if (opt.dataset.lastCost) {
            hint.innerHTML = '<div class="last-buy">' +
                '<span class="lb-k">آخر تنزيل</span>' +
                '<span class="lb-price">' + opt.dataset.lastCost + '</span>' +
                (opt.dataset.lastDate ? '<span class="lb-meta">' + opt.dataset.lastDate + '</span>' : '') +
                (opt.dataset.lastInvoice ? '<span class="lb-meta">' + opt.dataset.lastInvoice + '</span>' : '') +
                '<span class="lb-profit">ربح ' + (opt.dataset.lastProfit || opt.dataset.profit) + '%</span>' +
                '</div>';
        } else {
            hint.innerHTML = '<div class="last-buy-new">صنف جديد — الربح الافتراضي ' + (opt.dataset.profit || 0) + '%</div>';
        }
    }

    function loadSupplierPurchases() {
        const id = document.getElementById('supplierSelect').value;
        const box = document.getElementById('supplierPurchases');
        const body = document.getElementById('supplierPurchasesBody');
        const meta = document.getElementById('supplierPurchasesMeta');
        if (!id) {
            box.classList.add('d-none');
            return;
        }
        fetch(supplierPurchasesUrl + '/' + id + '/purchases', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                body.innerHTML = '';
                if (!data.items || !data.items.length) {
                    box.classList.remove('d-none');
                    meta.textContent = 'لا توجد مشتريات سابقة';
                    body.innerHTML = '<tr><td colspan="5">لم يُشترَ من هذا المورد بعد</td></tr>';
                    return;
                }
                data.items.forEach(function (item) {
                    body.insertAdjacentHTML('beforeend',
                        '<tr><td>' + item.name + '</td><td>' + money(item.qty) + '</td><td>' + money(item.cost) +
                        '</td><td>' + money(item.after) + '</td><td>' + item.invoices + '</td></tr>');
                });
                body.insertAdjacentHTML('beforeend',
                    '<tr class="fw-bold"><td>الإجمالي</td><td>' + money(data.qty) + '</td><td>' + money(data.cost) +
                    '</td><td>' + money(data.after) + '</td><td></td></tr>');
                meta.textContent = data.supplier;
                box.classList.remove('d-none');
            });
    }

    function headerReady() {
        const project = document.getElementById('projectSelect');
        const supplier = document.getElementById('supplierSelect');
        return !!(project && project.value && supplier && supplier.value);
    }

    function syncLineLock() {
        const ready = headerReady();
        const note = document.getElementById('linesLockNote');
        const table = document.getElementById('linesTable');
        const addBtn = document.getElementById('addLineBtn');
        if (note) note.classList.toggle('d-none', ready);
        if (table) table.classList.toggle('is-locked', !ready);
        if (addBtn) addBtn.disabled = !ready;
        document.querySelectorAll('.item-select').forEach(function (sel) {
            sel.disabled = !ready;
            if (window.jQuery) jQuery(sel).prop('disabled', !ready);
        });
        if (ready && !body.children.length) {
            addInvoiceLine();
        }
    }

    document.getElementById('supplierSelect').addEventListener('change', function () {
        loadSupplierPurchases();
        syncLineLock();
    });
    document.getElementById('projectSelect').addEventListener('change', syncLineLock);
    if (window.jQuery) {
        jQuery('#supplierSelect').on('change', function () {
            loadSupplierPurchases();
            syncLineLock();
        });
        jQuery('#projectSelect').on('change', syncLineLock);
        jQuery(document).on('select2:opening', '.item-select', function (e) {
            if (!headerReady()) {
                e.preventDefault();
                if (window.toastr) toastr.warning('اختر المشروع والمورد أولاً');
            }
        });
    }

    document.getElementById('addLineBtn').addEventListener('click', function () {
        if (!headerReady()) {
            if (window.toastr) toastr.warning('اختر المشروع والمورد أولاً');
            return;
        }
        addInvoiceLine();
    });

    if (existing.length) {
        existing.forEach(addInvoiceLine);
    }

    loadSupplierPurchases();
    syncLineLock();

    window.appendSelectOption = function (select, id, text, extra) {
        const option = new Option(text, id, true, true);
        if (extra) {
            Object.keys(extra).forEach(function (key) {
                option.dataset[key] = extra[key];
            });
        }
        select.append(option);
        $(select).val(id).trigger('change');
    };
})();
</script>
@endpush
