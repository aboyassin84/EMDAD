@extends('layouts.app')
@section('title', isset($invoice) ? 'تعديل فاتورة' : 'إصدار فاتورة شراء')

@section('content')
@php
    $editing = isset($invoice);
    $claim = $claim ?? ($editing ? $invoice->claim : null);
    $existingLines = old('lines');
    if (! is_array($existingLines)) {
        if ($editing) {
            $existingLines = $invoice->items->map(fn ($line) => [
                'supplier_id' => $line->supplier_id,
                'item_id' => $line->item_id,
                'quantity' => (float) $line->quantity,
                'unit_cost' => (float) $line->unit_cost,
                'profit_percent' => (float) $line->profit_percent,
            ])->values()->all();
        } else {
            $existingLines = $existingLinesOverride ?? [];
        }
    }
    $lastPurchases = $lastPurchases ?? [];
    $headerReady = $editing || old('project_id') || ($claim && $claim->project_id);
    $claimAmount = $claim ? (float) $claim->goodsSupplierTotal() : null;
    $claimNetAmount = $claim ? (float) $claim->supplierTotal() : null;
    $claimSuppliers = $claim
        ? $claim->suppliers->reject(fn ($row) => $row->isCompletion())->groupBy('supplier_id')->map(fn ($rows) => [
            'id' => (int) $rows->first()->supplier_id,
            'name' => $rows->first()->supplier_name,
            'amount' => (float) $rows->sum('amount'),
            'credit' => (float) $rows->sum('credit_applied'),
            'net' => (float) $rows->sum(fn ($row) => $row->netAmount()),
        ])->values()
        : collect();
    $claimCompletions = $claim
        ? $claim->suppliers->filter(fn ($row) => $row->isCompletion())
        : collect();
    $lineSuppliers = $claimSuppliers->isNotEmpty()
        ? $suppliers->whereIn('id', $claimSuppliers->pluck('id'))
        : $suppliers;
    $supplierCredits = $claim
        ? $lineSuppliers->mapWithKeys(function ($supplier) use ($claim) {
            $already = (float) ($claim->suppliers->firstWhere('supplier_id', $supplier->id)?->credit_applied ?? 0);

            return [$supplier->id => round($supplier->creditBalance() + $already, 3)];
        })
        : collect();
    $claimSuppliers = $claimSuppliers->map(function ($row) use ($supplierCredits) {
        $credit = (float) ($supplierCredits[$row['id']] ?? $row['credit'] ?? 0);
        $row['credit'] = $credit;
        $row['net'] = round(max(0, $row['amount'] - $credit), 3);

        return $row;
    });
    $showInvoiceCredit = $claimSuppliers->contains(fn ($row) => (float) $row['credit'] > 0.0005);
    $invoiceItemCatalog = $items->map(function ($item) use ($lastPurchases) {
        $last = $lastPurchases[$item->id] ?? null;

        $categoryName = $item->category->name ?? '';

        return [
            'id' => $item->id,
            'name' => $item->name,
            'category_name' => $categoryName,
            'text' => $item->name,
            'category_id' => $item->category_id,
            'profit' => (float) $item->default_profit_percent,
            'unit' => $item->unit,
            'lastCost' => $last['unit_cost'] ?? '',
            'lastProfit' => $last['profit_percent'] ?? '',
            'lastDate' => $last['invoice_date'] ?? '',
            'lastInvoice' => $last['number'] ?? '',
        ];
    })->values();
@endphp
<div class="container-fluid p-3 invoice-form-page">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">{{ $editing ? 'تعديل '.$invoice->number : 'إصدار فاتورة شراء' }}</h4>
        <span class="stat-chip">{{ $editing ? 'فاتورة غير مسددة قابلة للتعديل' : ($claim?->number ?? 'فاتورة جديدة') }}</span>
    </div>
    <style>
        .invoice-form-page .select2-results__option {
            white-space: normal !important;
            text-overflow: clip !important;
            line-height: 1.45;
        }
        .invoice-form-page .invoice-lines-table .select2-container--default .select2-selection--single .select2-selection__rendered {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            padding-inline-end: 12px;
        }
        .invoice-lines-table .line-item-wrap {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .invoice-lines-table .line-item-wrap .select2-container {
            flex: 1 1 auto;
            min-width: 0;
            width: auto !important;
        }
        .invoice-lines-table .add-row-item {
            flex: 0 0 42px;
            width: 42px;
            min-height: 42px;
            padding: 0;
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1;
        }
        tr[data-supplier-row].is-unbalanced > td {
            background: #f8d7da !important;
            color: #842029 !important;
            font-weight: 800;
        }
        tr[data-supplier-row].is-unbalanced > td[data-claim-supplier] {
            background: #dc3545 !important;
            color: #fff !important;
        }
        tr[data-supplier-row].is-balanced > td {
            background: #d1e7dd !important;
            color: #0f5132 !important;
        }
        .invoice-sum-card .small {
            font-weight: 700;
            color: #8a6d16;
        }
        .invoice-credit-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        .invoice-credit-strip > div {
            background: #fffdf6;
            border: 1px solid #ead9a6;
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
        }
        .invoice-credit-strip > div.is-return {
            background: #fff3cd;
            border-color: #e0cf9a;
        }
        .invoice-credit-strip span {
            display: block;
            font-size: 12px;
            color: #7a6840;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .invoice-credit-strip strong {
            font-size: 1.15rem;
            color: #1a2140;
        }
        .invoice-return-embed table {
            margin-bottom: 0;
        }
        #invoiceFormStatus {
            font-weight: 700;
        }
        @media (max-width: 767px) {
            .invoice-credit-strip { grid-template-columns: 1fr; }
        }
    </style>
    @include('partials.alerts')

    @if ($claim)
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>مرتبطة بالمطالبة {{ $claim->number }}</span>
                <a href="{{ route('claims.show', $claim) }}" class="btn btn-sm btn-outline-light">عرض المطالبة</a>
            </div>
            <div class="p-3">
                <div class="d-flex flex-wrap gap-3 small text-muted mb-1">
                    <span>المشروع: <strong class="text-dark">{{ $claim->project->name ?? '—' }}</strong></span>
                    @if ($claim->expenseTotal() > 0)
                        <span>مصروفات المطالبة: <strong class="text-dark">@money($claim->expenseTotal())</strong></span>
                    @endif
                </div>
                @if ($showInvoiceCredit)
                    <div class="invoice-credit-strip">
                        <div>
                            <span>أصل الموردين</span>
                            <strong>@money($claim->originalSupplierTotal())</strong>
                        </div>
                        <div class="is-return">
                            <span>مرتجع يُخصم</span>
                            <strong>@money($claimSuppliers->sum('credit'))</strong>
                        </div>
                        <div>
                            <span>صافي التحويل</span>
                            <strong>@money($claim->supplierTotal())</strong>
                        </div>
                    </div>
                    @include('claims.partials.return-sources', ['variant' => 'embed'])
                    <div class="small text-muted mt-2">أدخل أصل الأصناف كاملاً. المرتجع يُخصم مرة واحدة في إجمالي الفاتورة.</div>
                @else
                    <div class="small text-muted">صافي التحويل للموردين <strong class="text-dark">@money($claim->supplierTotal())</strong> — أدخل الأصناف بسعر الشراء الكامل.</div>
                    @if ($claimCompletions->isNotEmpty())
                        <div class="small text-info fw-bold mt-2">أسطر الاستكمال لا تُدخل كأصناف ولا تظهر في المحضر.</div>
                    @endif
                @endif
                <div id="invoiceFormStatus" class="alert alert-warning mt-3 mb-0 d-none"></div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('invoices.update', $invoice) : route('invoices.store') }}" enctype="multipart/form-data" id="invoiceForm" data-confirm-title="تأكيد حفظ الفاتورة">
        @csrf
        @if ($editing) @method('PUT') @endif
        @if ($claim)
            <input type="hidden" name="financial_claim_id" value="{{ $claim->id }}">
            @if ($claim->project_id)
                <input type="hidden" name="project_id" id="projectSelect" value="{{ $claim->project_id }}">
            @endif
        @endif

        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head"><i class="fas fa-sliders me-1"></i> بيانات الفاتورة</div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">التاريخ</label>
                        <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $editing ? $invoice->invoice_date->format('Y-m-d') : now()->toDateString()) }}" required>
                    </div>
                    @if ($claim && $claim->project_id)
                        <div class="col-md-9">
                            <label class="form-label fw-bold">المشروع</label>
                            <input class="form-control" value="{{ $claim->project->name ?? '—' }}" readonly>
                        </div>
                    @else
                        <div class="col-md-9">
                            <label class="form-label fw-bold">المشروع</label>
                            <select name="project_id" id="projectSelect" class="form-select" required>
                                <option value="">اختر المشروع</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected(old('project_id', $editing ? $invoice->project_id : '') == $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($claim)
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">إجمالي الموردين في المطالبة — أضف الأصناف بحرية لكل مورد</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center mb-0 align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>المورد</th>
                                <th>المطلوب في المطالبة</th>
                                @if ($showInvoiceCredit)
                                    <th>مرتجع</th>
                                    <th>الصافي للتحويل</th>
                                @endif
                                <th>المُدخل في الفاتورة</th>
                                <th style="min-width:180px">صورة فاتورة المورد</th>
                                <th style="min-width:180px">صورة التحويل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($claimSuppliers as $row)
                                @php
                                    $existing = $editing
                                        ? $invoice->attachments->where('supplier_id', $row['id'])
                                        : collect();
                                @endphp
                                <tr data-supplier-row="{{ $row['id'] }}" class="is-unbalanced">
                                    <td>{{ $row['name'] }}</td>
                                    <td>@money($row['amount'])</td>
                                    @if ($showInvoiceCredit)
                                        <td class="text-danger fw-bold">@money($row['credit'])</td>
                                        <td>@money($row['net'])</td>
                                    @endif
                                    <td class="fw-bold" data-claim-supplier="{{ $row['id'] }}">0.000</td>
                                    <td class="text-start">
                                        <input type="file" name="supplier_files[{{ $row['id'] }}][invoice][]" class="form-control form-control-sm" multiple accept="image/*,.pdf">
                                        @foreach ($existing->where('kind', 'invoice_copy') as $attachment)
                                            <div class="small mt-1">
                                                <a href="{{ route('invoices.attachments.download', [$invoice, $attachment]) }}">{{ $attachment->original_name }}</a>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="text-start">
                                        <input type="file" name="supplier_files[{{ $row['id'] }}][transfer][]" class="form-control form-control-sm" multiple accept="image/*,.pdf">
                                        @foreach ($existing->where('kind', 'transfer') as $attachment)
                                            <div class="small mt-1">
                                                <a href="{{ route('invoices.attachments.download', [$invoice, $attachment]) }}">{{ $attachment->original_name }}</a>
                                            </div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-1"></i> أصناف الفاتورة</span>
                <span class="small">نفس المورد يمكن تكرار أصناف متعددة في أسطر منفصلة</span>
            </div>
            <div class="p-3 pb-0">
                <div class="lines-lock-note {{ $headerReady ? 'd-none' : '' }}" id="linesLockNote">
                    اختر المشروع أولاً حتى تتمكن من إضافة الأصناف.
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle invoice-lines-table {{ $headerReady ? '' : 'is-locked' }}" id="linesTable">
                    <thead class="table-dark">
                        <tr>
                            <th style="min-width:280px">المورد</th>
                            <th style="min-width:220px">الصنف</th>
                            <th style="min-width:90px">الكمية</th>
                            <th style="min-width:110px">سعر الشراء</th>
                            <th style="min-width:100px">نسبة الربح %</th>
                            <th style="min-width:110px">صافي الربح</th>
                            <th style="min-width:110px">إجمالي الربح</th>
                            <th style="min-width:110px">الإجمالي الأصلي</th>
                            <th style="min-width:120px">بعد الربح</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="linesBody"></tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-success" id="addLineBtn" {{ $headerReady ? '' : 'disabled' }}><i class="fas fa-plus"></i> إضافة صنف</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#quickSupplierModal"><i class="fas fa-truck"></i> مورد جديد</button>
            </div>
        </div>

        <div class="row g-3 mb-3">
            @if ($claim)
            <div class="col-md-3">
                <div class="invoice-sum-card original">
                    <div class="label">أصل الموردين</div>
                    <div class="value" id="claimCost">{{ \App\Support\Money::format($claim->originalSupplierTotal()) }}</div>
                </div>
            </div>
            @endif
            <div class="col-md-{{ $claim ? '3' : '4' }}">
                <div class="invoice-sum-card original">
                    <div class="label">إجمالي الفاتورة</div>
                    <div class="value" id="sumCost">0.000</div>
                    <div class="small mt-1 {{ $showInvoiceCredit ? '' : 'd-none' }}" id="sumCreditNote"></div>
                </div>
            </div>
            <div class="col-md-{{ $claim ? '3' : '4' }}">
                <div class="invoice-sum-card profit">
                    <div class="label">قيمة الربح</div>
                    <div class="value" id="sumProfit">0.000</div>
                </div>
            </div>
            <div class="col-md-{{ $claim ? '3' : '4' }}">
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

        @if ($claim && ! $editing)
            <div id="shortfallDeferBox" class="alert alert-dark mb-3 d-none">
                <div class="fw-bold mb-2">أصناف الفاتورة أكبر من مبلغ المطالبة. أدخل السعر الحقيقي ثم احفظ الفرق لاستكماله لاحقاً.</div>
                <div id="shortfallDeferList" class="mb-2"></div>
                <div class="form-check">
                    <input type="hidden" name="defer_shortfalls" value="0">
                    <input class="form-check-input" type="checkbox" name="defer_shortfalls" value="1" id="deferShortfalls" checked>
                    <label class="form-check-label fw-bold" for="deferShortfalls">حفظ الفرق كاستكمال يظهر تلقائياً عند اختيار نفس المورد في مطالبة جديدة (بدون كمية في المحضر)</label>
                </div>
            </div>
        @endif

        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-5" id="saveInvoiceBtn">{{ $editing ? 'حفظ تعديلات الفاتورة' : 'إصدار الفاتورة' }}</button>
    </form>
</div>

@include('partials.quick-modals')

<template id="lineTemplate">
    <tr class="invoice-line">
        <td class="line-supplier-cell">
            <select name="lines[__i__][supplier_id]" class="form-select line-supplier" required>
                <option value="">اختر المورد</option>
                @foreach ($lineSuppliers as $supplier)
                    <option value="{{ $supplier->id }}" data-category="{{ $supplier->category_id }}">{{ $supplier->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <div class="line-item-wrap">
                <select name="lines[__i__][item_id]" class="form-select item-select" required>
                    <option value="">اختر المورد أولاً</option>
                </select>
                <button type="button" class="btn btn-outline-primary add-row-item" title="صنف جديد لهذه الفئة">+</button>
            </div>
            <div class="item-hint d-none"></div>
        </td>
        <td><input type="number" step="0.001" min="0.001" name="lines[__i__][quantity]" class="form-control qty" value="1" required></td>
        <td><input type="number" step="0.001" min="0" name="lines[__i__][unit_cost]" class="form-control cost" value="0" required></td>
        <td><input type="number" step="0.001" min="0" name="lines[__i__][profit_percent]" class="form-control profit" value="0" required></td>
        <td><input type="text" class="form-control unit-profit" readonly></td>
        <td><input type="text" class="form-control line-profit" readonly></td>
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
    const hasOld = @json(is_array(old('lines')));
    const draftKey = @json($editing ? 'invoice.'.$invoice->id : 'invoice.new.'.($claim->id ?? 'none'));
    const serverStamp = @json($editing ? $invoice->updated_at->timestamp : 0);
    const claimAmount = @json($claimAmount);
    const claimNetAmount = @json($claimNetAmount);
    const claimSuppliers = @json($claimSuppliers);
    const supplierCredits = @json($supplierCredits ?? new \stdClass());
    window.invoiceItemCatalog = @json($invoiceItemCatalog);

    function money(n) { return (Math.round(n * 1000) / 1000).toFixed(3); }

    function recalcRow(row) {
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const percent = parseFloat(row.querySelector('.profit').value) || 0;
        const unitProfit = cost * (percent / 100);
        const unitAfter = cost + unitProfit;
        row.querySelector('.unit-profit').value = money(unitProfit);
        row.querySelector('.line-profit').value = money(qty * unitProfit);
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
        const bySupplier = {};
        document.querySelectorAll('.invoice-line').forEach(function (row) {
            const sid = row.querySelector('.line-supplier')?.value;
            const lineCost = parseFloat(row.querySelector('.line-cost').value) || 0;
            if (!sid) return;
            bySupplier[sid] = (bySupplier[sid] || 0) + lineCost;
        });
        let credit = 0;
        Object.keys(bySupplier).forEach(function (sid) {
            const avail = parseFloat((supplierCredits && supplierCredits[sid]) || 0) || 0;
            credit += Math.min(Math.max(0, avail), bySupplier[sid]);
        });
        const netCost = Math.max(0, cost - credit);
        const netAfter = Math.max(0, after - credit);
        document.getElementById('sumCost').textContent = money(netCost);
        document.getElementById('sumAfter').textContent = money(netAfter);
        document.getElementById('sumProfit').textContent = money(after - cost);
        const creditNote = document.getElementById('sumCreditNote');
        if (creditNote) {
            creditNote.classList.toggle('d-none', credit <= 0.0005);
            if (credit > 0.0005) {
                creditNote.textContent = 'أصل ' + money(cost) + ' − مرتجع ' + money(credit);
            }
        }
        document.querySelectorAll('[data-claim-supplier]').forEach(function (cell) {
            const sid = cell.dataset.claimSupplier;
            const entered = bySupplier[sid] || 0;
            cell.textContent = money(entered);
        });
        let overMessages = [];
        let warnMessages = [];
        (claimSuppliers || []).forEach(function (sup) {
            const entered = bySupplier[String(sup.id)] || 0;
            const row = document.querySelector('[data-supplier-row="' + sup.id + '"]');
            const over = entered - sup.amount > 0.0005;
            const matched = Math.abs(entered - sup.amount) <= 0.0005;
            if (row) {
                row.classList.toggle('is-unbalanced', !matched);
                row.classList.toggle('is-balanced', matched);
                row.classList.remove('table-danger');
            }
            if (over) {
                overMessages.push(sup.name + ': الحقيقي ' + money(entered) + ' − المطالبة ' + money(sup.amount) + ' = فرق ' + money(entered - sup.amount));
            } else if (!matched && entered > 0) {
                warnMessages.push(sup.name + ': المدخل ' + money(entered) + ' وأصل المطالبة ' + money(sup.amount));
            }
        });
        if (claimAmount !== null && cost > 0 && Math.abs(cost - claimAmount) > 0.0005 && !overMessages.length) {
            warnMessages.unshift('أصل الأصناف (' + money(cost) + ') لا يساوي أصل المطالبة (' + money(claimAmount) + ').');
        }
        const status = document.getElementById('invoiceFormStatus');
        if (status) {
            const msgs = overMessages.concat(warnMessages);
            status.classList.toggle('d-none', msgs.length === 0);
            status.classList.toggle('alert-danger', false);
            status.classList.toggle('alert-warning', msgs.length > 0);
            status.textContent = msgs.length ? msgs.join(' — ') : '';
        }
        const deferBox = document.getElementById('shortfallDeferBox');
        const deferList = document.getElementById('shortfallDeferList');
        if (deferBox) {
            deferBox.classList.toggle('d-none', overMessages.length === 0);
            if (deferList) deferList.textContent = overMessages.join(' — ');
        }
        const saveBtn = document.getElementById('saveInvoiceBtn');
        if (saveBtn) saveBtn.disabled = false;
        window.invoiceHasOverrun = false;
        window.invoiceOverrunText = '';
    }

    function bindRow(row) {
        row.querySelectorAll('.qty, .cost, .profit').forEach(function (el) {
            el.addEventListener('input', function () { recalcRow(row); });
        });
        const supplierSel = row.querySelector('.line-supplier');
        if (supplierSel) {
            supplierSel.addEventListener('change', function () {
                filterItemsForRow(row);
                recalcTotals();
            });
            if (window.jQuery) {
                jQuery(supplierSel).on('change', function () {
                    filterItemsForRow(row);
                    recalcTotals();
                });
            }
        }
        function onItemChange() {
            if (row.dataset.skipAuto === '1') return;
            applyItemDefaults(row);
        }
        row.querySelector('.item-select').addEventListener('change', onItemChange);
        if (window.jQuery) {
            jQuery(row.querySelector('.item-select')).on('change', onItemChange);
        }
        const addItemBtn = row.querySelector('.add-row-item');
        if (addItemBtn) {
            addItemBtn.addEventListener('click', function () {
                window.lastInvoiceLine = row;
                const supplier = row.querySelector('.line-supplier');
                if (!supplier || !supplier.value) {
                    if (window.toastr) toastr.warning('اختر المورد أولاً');
                    return;
                }
                const modalEl = document.getElementById('quickItemModal');
                if (modalEl && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        }
        row.querySelector('.remove-line').addEventListener('click', function () {
            row.remove();
            recalcTotals();
        });
        if (window.enhanceSelects) window.enhanceSelects(row);
        filterItemsForRow(row);
        recalcRow(row);
    }

    function destroySelect2(el) {
        if (!window.jQuery) return;
        const $el = jQuery(el);
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
    }

    function itemLabel(item) {
        return item.name || item.text || '';
    }

    function makeItemOption(item, selected) {
        const opt = new Option(itemLabel(item), item.id, false, !!selected);
        opt.dataset.category = item.category_id || '';
        opt.dataset.categoryName = item.category_name || '';
        opt.dataset.profit = item.profit ?? 0;
        opt.dataset.unit = item.unit || '';
        if (item.lastCost) opt.dataset.lastCost = item.lastCost;
        if (item.lastProfit) opt.dataset.lastProfit = item.lastProfit;
        if (item.lastDate) opt.dataset.lastDate = item.lastDate;
        if (item.lastInvoice) opt.dataset.lastInvoice = item.lastInvoice;
        return opt;
    }

    function filterItemsForRow(row, keepValue) {
        const supplierSel = row.querySelector('.line-supplier');
        const itemSel = row.querySelector('.item-select');
        const hint = row.querySelector('.item-hint');
        if (!supplierSel || !itemSel) return;
        const cat = String(supplierSel.options[supplierSel.selectedIndex]?.dataset.category || '');
        const current = keepValue || itemSel.value;
        destroySelect2(itemSel);
        itemSel.innerHTML = '';
        const placeholder = new Option(supplierSel.value ? (cat ? 'اختر الصنف' : 'لا توجد أصناف لفئة هذا المورد') : 'اختر المورد أولاً', '', false, false);
        itemSel.append(placeholder);
        let kept = false;
        if (cat) {
            (window.invoiceItemCatalog || []).forEach(function (item) {
                if (String(item.category_id) !== cat) return;
                const selected = String(item.id) === String(current);
                if (selected) kept = true;
                itemSel.append(makeItemOption(item, selected));
            });
        }
        if (!kept) {
            itemSel.value = '';
            if (hint) hint.innerHTML = '';
        }
        if (window.enhanceSelects) window.enhanceSelects(itemSel);
    }
    window.filterInvoiceItemsForRow = filterItemsForRow;

    function rowSupplierCategory(row) {
        const supplierSel = row && row.querySelector('.line-supplier');
        if (!supplierSel) return '';
        return supplierSel.options[supplierSel.selectedIndex]?.dataset.category || '';
    }

    window.addInvoiceLine = function (preset) {
        const html = tpl.replaceAll('__i__', idx++);
        body.insertAdjacentHTML('beforeend', html);
        const row = body.lastElementChild;
        if (preset) {
            row.dataset.skipAuto = '1';
            if (preset.supplier_id) row.querySelector('.line-supplier').value = preset.supplier_id;
            row.querySelector('.qty').value = preset.quantity;
            row.querySelector('.cost').value = preset.unit_cost;
            row.querySelector('.profit').value = preset.profit_percent;
        }
        bindRow(row);
        if (preset && preset.item_id) {
            filterItemsForRow(row, preset.item_id);
            row.querySelector('.item-select').value = preset.item_id;
            if (window.jQuery) jQuery(row.querySelector('.item-select')).val(String(preset.item_id)).trigger('change.select2');
        }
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
        if (!row) return;
        const hint = row.querySelector('.item-hint');
        if (hint) hint.innerHTML = '';
    }

    function headerReady() {
        const project = document.getElementById('projectSelect');
        return !!(project && project.value);
    }

    function syncLineLock() {
        const ready = headerReady();
        const note = document.getElementById('linesLockNote');
        const table = document.getElementById('linesTable');
        const addBtn = document.getElementById('addLineBtn');
        if (note) note.classList.toggle('d-none', ready);
        if (table) table.classList.toggle('is-locked', !ready);
        if (addBtn) addBtn.disabled = !ready;
        document.querySelectorAll('.item-select, .line-supplier').forEach(function (sel) {
            sel.disabled = !ready;
            if (window.jQuery) jQuery(sel).prop('disabled', !ready);
        });
        if (ready && !body.children.length) {
            addInvoiceLine();
        }
    }

    document.getElementById('projectSelect').addEventListener('change', syncLineLock);
    if (window.jQuery) {
        jQuery('#projectSelect').on('change', syncLineLock);
        jQuery(document).on('select2:opening', '.item-select, .line-supplier', function (e) {
            if (!headerReady()) {
                e.preventDefault();
                if (window.toastr) toastr.warning('اختر المشروع أولاً');
                return;
            }
            if (this.classList.contains('item-select')) {
                const row = this.closest('.invoice-line');
                const supplier = row && row.querySelector('.line-supplier');
                const cat = supplier && supplier.options[supplier.selectedIndex] ? supplier.options[supplier.selectedIndex].dataset.category : '';
                if (!supplier || !supplier.value) {
                    e.preventDefault();
                    if (window.toastr) toastr.warning('اختر المورد أولاً لعرض أصنافه');
                    return;
                }
                if (!cat) {
                    e.preventDefault();
                    if (window.toastr) toastr.warning('هذا المورد بلا فئة. حدّد فئته من شاشة الموردين.');
                }
            }
        });
    }

    body.addEventListener('focusin', function (e) {
        const row = e.target.closest('.invoice-line');
        if (row) window.lastInvoiceLine = row;
    });

    document.getElementById('invoiceForm').addEventListener('click', function (e) {
        const submitter = e.target.closest('#saveInvoiceBtn, button[type="submit"]');
        if (!submitter) return;
        if (window.invoiceHasOverrun) {
            e.preventDefault();
            e.stopImmediatePropagation();
            if (window.toastr) toastr.error(window.invoiceOverrunText || 'أصناف أحد الموردين تتجاوز مبلغ المطالبة.');
        }
    }, true);

    document.getElementById('addLineBtn').addEventListener('click', function () {
        if (!headerReady()) {
            if (window.toastr) toastr.warning('اختر المشروع أولاً');
            return;
        }
        addInvoiceLine();
    });

    function collectInvoiceDraft() {
        const lines = [];
        document.querySelectorAll('.invoice-line').forEach(function (row) {
            lines.push({
                supplier_id: row.querySelector('.line-supplier')?.value || '',
                item_id: row.querySelector('.item-select')?.value || '',
                quantity: row.querySelector('.qty')?.value || '',
                unit_cost: row.querySelector('.cost')?.value || '',
                profit_percent: row.querySelector('.profit')?.value || ''
            });
        });
        return {
            stamp: serverStamp,
            invoice_date: document.querySelector('#invoiceForm [name="invoice_date"]')?.value || '',
            project_id: document.getElementById('projectSelect')?.value || '',
            notes: document.querySelector('#invoiceForm [name="notes"]')?.value || '',
            lines: lines
        };
    }

    let linesToLoad = Array.isArray(existing) ? existing : [];
    if (!hasOld && window.emdadDraft) {
        const draft = window.emdadDraft.unpack(draftKey, serverStamp);
        if (draft && draft.lines && draft.lines.length) {
            linesToLoad = draft.lines;
            const dateEl = document.querySelector('#invoiceForm [name="invoice_date"]');
            if (draft.invoice_date && dateEl) dateEl.value = draft.invoice_date;
            const notesEl = document.querySelector('#invoiceForm [name="notes"]');
            if (draft.notes != null && notesEl) notesEl.value = draft.notes;
            const projectEl = document.getElementById('projectSelect');
            if (draft.project_id && projectEl && projectEl.tagName === 'SELECT') {
                projectEl.value = draft.project_id;
                if (window.jQuery) jQuery(projectEl).val(draft.project_id).trigger('change');
            }
        }
    }
    if (linesToLoad.length) {
        linesToLoad.forEach(addInvoiceLine);
    }
    if (window.emdadDraft) window.emdadDraft.bind(document.getElementById('invoiceForm'), draftKey, collectInvoiceDraft);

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

    window.appendSupplierToLines = function (id, text, extra) {
        extra = extra || {};
        function makeOpt() {
            const opt = new Option(text, id, false, false);
            if (extra.category_id) opt.dataset.category = extra.category_id;
            return opt;
        }
        document.querySelectorAll('.line-supplier').forEach(function (select) {
            if ([].some.call(select.options, function (o) { return String(o.value) === String(id); })) return;
            select.append(makeOpt());
        });
        const tplEl = document.getElementById('lineTemplate');
        if (tplEl) {
            const tmp = document.createElement('tbody');
            tmp.innerHTML = tplEl.innerHTML;
            const sel = tmp.querySelector('.line-supplier');
            if (sel && ![].some.call(sel.options, function (o) { return String(o.value) === String(id); })) {
                sel.append(makeOpt());
                tplEl.innerHTML = tmp.innerHTML;
            }
        }
        const lastRow = document.querySelector('#linesBody .invoice-line:last-child');
        const last = lastRow ? lastRow.querySelector('.line-supplier') : null;
        if (last) {
            last.value = id;
            if (window.jQuery) jQuery(last).val(id).trigger('change');
            filterItemsForRow(lastRow);
        }
        document.getElementById('invoiceForm')?.dispatchEvent(new Event('change'));
    };

    window.invoiceSupplierCategory = function () {
        const row = window.lastInvoiceLine || document.querySelector('#linesBody .invoice-line:last-child');
        return rowSupplierCategory(row);
    };
})();
</script>
@endpush
