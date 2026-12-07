@extends('layouts.app')
@section('title', 'إصدار مطالبة مالية')

@section('content')
@php
    $allowed = ['suppliers', 'funding', 'expenses'];
    $type = old('type', request('type'));
    if (! in_array($type, $allowed, true)) {
        $type = 'suppliers';
    }
@endphp
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">إصدار مطالبة مالية</h4>
        <div class="small mt-1 opacity-75">اختر نوع المطالبة ثم أكمل البيانات</div>
    </div>
    @include('partials.alerts')

    <form method="POST" action="{{ route('claims.store') }}" enctype="multipart/form-data" id="claimForm" data-confirm-title="تأكيد إصدار المطالبة المالية">
        @csrf
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">نوع المطالبة</div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                        <label class="claim-type-card type-invoices {{ $type === 'suppliers' ? 'active' : '' }}">
                            <input type="radio" name="type" value="suppliers" class="form-check-input" @checked($type === 'suppliers')>
                            <span class="type-ico"><i class="fas fa-truck"></i></span>
                            <div>
                                <strong>مطالبة موردين</strong>
                                <div class="small text-muted">تحصيل أسعار معتمدة لموردين متعددين ثم الشراء</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="claim-type-card type-funding {{ $type === 'funding' ? 'active' : '' }}">
                            <input type="radio" name="type" value="funding" class="form-check-input" @checked($type === 'funding')>
                            <span class="type-ico"><i class="fas fa-wallet"></i></span>
                            <div>
                                <strong>مطالبة تمويل</strong>
                                <div class="small text-muted">إضافة رصيد للخزينة قبل الشراء</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="claim-type-card type-expenses {{ $type === 'expenses' ? 'active' : '' }}">
                            <input type="radio" name="type" value="expenses" class="form-check-input" @checked($type === 'expenses')>
                            <span class="type-ico"><i class="fas fa-receipt"></i></span>
                            <div>
                                <strong>مطالبة مصروفات</strong>
                                <div class="small text-muted">إصدار مستقل، تحصيل، وتُحسب ضمن إجمالي المطالبات</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="{{ route('expenses.index') }}" class="claim-type-card type-treasury text-decoration-none">
                            <span class="type-ico"><i class="fas fa-vault"></i></span>
                            <div>
                                <strong>مصروف من الخزينة</strong>
                                <div class="small text-muted">صرف مباشر الآن دون مطالبة، أو حفظه لإضافته لاحقاً</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-bar row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label">تاريخ المطالبة</label>
                <input type="date" name="claim_date" class="form-control" value="{{ old('claim_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-4" id="projectField">
                <label class="form-label">المشروع <span class="text-danger">*</span></label>
                <select name="project_id" class="form-select" id="claimProject" required>
                    <option value="">اختر المشروع</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">ملاحظات</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="صيغة اختيارية تُطبع مع المطالبة">
            </div>
        </div>

        <div id="suppliersPane">
            <div class="alert alert-dark" id="claimSuppliersHint">
                أدخل لكل مورد <strong>أصل مبلغ الفاتورة/العرض</strong>. إن كان له مرتجع غير مسوّى يُخصم تلقائياً ويظهر الصافي للتحويل. الأصناف تُدخل لاحقاً في الفاتورة بسعر الشراء الكامل.
            </div>
            <div class="alert alert-warning fw-bold d-none" id="claimProjectFirst">اختر المشروع أولاً حتى تُسجَّل المطالبة ومصروفاتها على حسابه.</div>
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head d-flex justify-content-between align-items-center">
                    <span>موردو المطالبة</span>
                    <button type="button" class="btn btn-sm claim-new-supplier-btn" id="openClaimSupplierModal">مورد جديد</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="min-width:220px">المورد</th>
                                <th>المصرف</th>
                                <th>رقم الحساب</th>
                                <th>اسم المستفيد</th>
                                <th>البيان</th>
                                <th style="min-width:140px">أصل المبلغ</th>
                                <th style="min-width:140px">الصافي للتحويل</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="claimSuppliersBody"></tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success" id="addClaimSupplier">إضافة مورد</button>
                    </div>
                    <div class="fw-bold">إجمالي الموردين: <span id="sCost">0.000</span></div>
                </div>
            </div>
        </div>

        <div id="expensesPane">
            <div class="row g-3 mb-3" id="expenseClaimMeta">
                <div class="col-md-7">
                    <label class="form-label">ربط بمطالبة موردين <span class="text-muted">(اختياري)</span></label>
                    <select name="related_claim_id" class="form-select" id="relatedClaim">
                        <option value="">مطالبة مستقلة — بدون ربط</option>
                        @foreach ($supplierClaims as $linked)
                            <option value="{{ $linked->id }}" @selected(old('related_claim_id') == $linked->id)>
                                {{ $linked->number }} — {{ $linked->project->name ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">نسبة الربح % <span class="text-muted">(اختياري)</span></label>
                    <input type="number" step="0.001" min="0" max="1000" name="profit_percent" class="form-control" value="{{ old('profit_percent', 0) }}">
                </div>
            </div>
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">مصروفات المطالبة</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>البيان</th>
                                <th style="min-width:140px">المبلغ</th>
                                <th>اسم المستفيد</th>
                                <th>المصرف</th>
                                <th>رقم الحساب</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="claimExpensesBody"></tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#claimExpenseModal">إضافة مصروف</button>
                    <div class="fw-bold">إجمالي المصروفات: <span id="cCost">0.000</span></div>
                </div>
                @if ($expenses->isNotEmpty())
                    <div class="p-3 pt-0">
                        <div class="small text-muted mb-2">مصروفات محفوظة وغير مصروفة — أضفها لهذه المطالبة:</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($expenses->where('payment_status', 'unpaid') as $expense)
                                <button type="button" class="btn btn-sm btn-outline-secondary add-saved-expense"
                                        data-id="{{ $expense->id }}" data-title="{{ $expense->title }}" data-amount="{{ $expense->amount }}"
                                        data-beneficiary="{{ $expense->beneficiary_name }}" data-bank="{{ $expense->bank_name }}" data-account="{{ $expense->account_number }}">
                                    {{ $expense->number }} — {{ $expense->title }} (@money($expense->amount))
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <template id="claimExpenseTpl">
            <tr class="claim-exp-row">
                <td>
                    <input type="hidden" name="expense_lines[__i__][id]" value="">
                    <input type="text" name="expense_lines[__i__][title]" class="form-control" placeholder="بيان المصروف" required>
                </td>
                <td><input type="number" step="0.001" min="0.001" name="expense_lines[__i__][amount]" class="form-control claim-exp-amt" required></td>
                <td><input type="text" name="expense_lines[__i__][beneficiary_name]" class="form-control" placeholder="اختياري"></td>
                <td>
                    @include('partials.bank-select', [
                        'name' => 'expense_lines[__i__][bank_name]',
                        'value' => '',
                        'class' => 'form-select',
                    ])
                </td>
                <td><input type="text" name="expense_lines[__i__][account_number]" class="form-control" dir="ltr" placeholder="اختياري"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger ce-remove">حذف</button></td>
            </tr>
        </template>

        <template id="claimSupplierTpl">
            <tr class="claim-sup-row">
                <td>
                    <select name="supplier_lines[__i__][supplier_id]" class="form-select claim-supplier" required>
                        <option value="">اختر المورد</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" data-bank="{{ $supplier->bank_name }}" data-account="{{ $supplier->account_number }}" data-beneficiary="{{ $supplier->beneficiary_name }}" data-credit="{{ $supplier->creditBalance() }}" data-shortfall="{{ $supplier->shortfallBalance() }}">{{ $supplier->name }}{{ $supplier->shortfallBalance() > 0 ? ' (استكمال '.$supplier->shortfallBalance().')' : '' }}{{ $supplier->creditBalance() > 0 ? ' (رصيد '.$supplier->creditBalance().')' : '' }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="cs-bank text-muted">—</td>
                <td class="cs-account text-muted">—</td>
                <td class="cs-beneficiary text-muted">—</td>
                <td>
                    <input type="text" name="supplier_lines[__i__][description]" class="form-control" placeholder="عرض / أصناف">
                    <div class="small text-warning fw-bold mt-1 claim-credit-note d-none"></div>
                    <div class="small text-info fw-bold mt-1 claim-shortfall-note d-none"></div>
                    <label class="form-check mt-1 claim-completion-wrap d-none">
                        <input type="hidden" name="supplier_lines[__i__][is_completion]" value="0">
                        <input type="checkbox" class="form-check-input claim-completion" name="supplier_lines[__i__][is_completion]" value="1">
                        <span class="form-check-label">استكمال الفرق السابق</span>
                    </label>
                </td>
                <td>
                    <input type="number" step="0.001" min="0.001" name="supplier_lines[__i__][amount]" class="form-control claim-amt" required placeholder="أصل الفاتورة">
                    <input type="hidden" name="supplier_lines[__i__][credit_applied]" class="claim-credit" value="0">
                </td>
                <td class="fw-bold claim-net">0.000</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger cs-remove">حذف</button></td>
            </tr>
        </template>

        <div id="fundingPane" class="d-none">
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">مبلغ التمويل المطلوب</div>
                <div class="p-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-bold">المبلغ الذي سيُضاف للخزينة عند الاستلام</label>
                            <input type="number" step="0.001" min="0.001" name="amount" class="form-control form-control-lg" value="{{ old('amount') }}" placeholder="0.000">
                        </div>
                        <div class="col-md-7">
                            <div class="p-3 rounded h-100" style="background:#fffdf6;border:1px solid #ead9a6">
                                اطبع المطالبة وقدّمها للإدارة. بعد استلام المبلغ اضغط «تأكيد الاستلام» لتسجيل إيداع في الخزينة تلقائياً.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">المطالبة الأصلية / صور التحويل</label>
            <input type="file" name="attachments[]" class="form-control" multiple accept="image/*,.pdf">
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="settle_now" value="1" id="settleNow">
            <label class="form-check-label" for="settleNow" id="settleNowLabel">تسجيل الاستلام الآن</label>
        </div>
        <div class="mb-3 d-none" id="receivedNowBox">
            <label class="form-label fw-bold">المبلغ المستلم فعلياً</label>
            <input type="number" step="0.001" min="0.001" name="received_amount" class="form-control" value="{{ old('received_amount') }}" placeholder="قد يختلف عن مبلغ المطالبة">
            <div class="form-text">إذا استلمت 80 أو 120 والمطالبة 100 سجّل المبلغ الفعلي هنا.</div>
        </div>
        <button class="btn btn-emdad-save w-100 py-3 fs-5"><i class="fas fa-floppy-disk"></i> إصدار المطالبة</button>
    </form>
</div>

<div class="modal fade supplier-modal" id="claimSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-truck"></i> إضافة مورد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('suppliers.partials.form-fields', [
                    'named' => false,
                    'showNotes' => false,
                    'categories' => $categories,
                    'ids' => [
                        'name' => 'csName',
                        'category_id' => 'csCategory',
                        'phone' => 'csPhone',
                        'referred_by' => 'csReferred',
                        'beneficiary_name' => 'csBeneficiary',
                        'bank_name' => 'csBank',
                        'account_number' => 'csAccount',
                    ],
                ])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="csSave"><i class="fas fa-save me-1"></i> حفظ</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="claimExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة مصروف لهذه المطالبة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">بيان المصروف</label>
                <input class="form-control mb-2" id="ceTitle" placeholder="مثال: نقل / أجور">
                <label class="form-label">المبلغ</label>
                <input type="number" step="0.001" min="0.001" class="form-control mb-2" id="ceAmount">
                <label class="form-label">اسم المستفيد <span class="text-muted">(اختياري)</span></label>
                <input class="form-control mb-2" id="ceBeneficiary" placeholder="كما يظهر في الحساب">
                <label class="form-label">المصرف <span class="text-muted">(اختياري)</span></label>
                @include('partials.bank-select', ['name' => '', 'id' => 'ceBank', 'value' => '', 'class' => 'form-select mb-2'])
                <label class="form-label">رقم الحساب <span class="text-muted">(اختياري)</span></label>
                <input class="form-control" id="ceAccount" dir="ltr" placeholder="رقم الحساب أو المحفظة">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="ceSave">إضافة للمطالبة</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function money(n){ return (Math.round(n*1000)/1000).toFixed(3); }
function sumSuppliers(){
    const s = window.emdadSupplierCredit ? window.emdadSupplierCredit.applyAll() : 0;
    let e = 0;
    document.querySelectorAll('#claimExpensesBody .claim-exp-amt').forEach(function(el){ e += parseFloat(el.value)||0; });
    const sEl = document.getElementById('sCost');
    const eEl = document.getElementById('cCost');
    if (sEl) sEl.textContent = money(s);
    if (eEl) eEl.textContent = money(e);
}
function claimType(){
    return document.querySelector('input[name="type"]:checked')?.value || 'suppliers';
}
function projectReady(){
    return !!(document.getElementById('claimProject')?.value);
}
function toggleClaimType(){
    const type = claimType();
    const suppliersPane = document.getElementById('suppliersPane');
    const expensesPane = document.getElementById('expensesPane');
    const fundingPane = document.getElementById('fundingPane');
    const expenseMeta = document.getElementById('expenseClaimMeta');
    suppliersPane.classList.toggle('d-none', type !== 'suppliers');
    expensesPane.classList.toggle('d-none', type !== 'suppliers' && type !== 'expenses');
    fundingPane.classList.toggle('d-none', type !== 'funding');
    if (expenseMeta) expenseMeta.classList.toggle('d-none', type !== 'expenses');
    const project = document.getElementById('claimProject');
    const projectWrap = document.getElementById('projectField');
    if (project) project.required = true;
    if (projectWrap) projectWrap.classList.remove('d-none');
    document.getElementById('settleNowLabel').textContent = type === 'funding'
        ? 'تسجيل الاستلام الآن وإيداع مبلغ التمويل في الخزينة'
        : (type === 'expenses'
            ? 'تسجيل التحصيل الآن'
            : 'تسجيل الاستلام الآن وإيداع المبلغ الفعلي في الخزينة');
    document.querySelectorAll('.claim-type-card').forEach(function (card) {
        const input = card.querySelector('input');
        card.classList.toggle('active', !!(input && input.checked));
    });
    suppliersPane.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.disabled = type !== 'suppliers';
    });
    expensesPane.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.disabled = type !== 'suppliers' && type !== 'expenses';
    });
    fundingPane.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.disabled = type !== 'funding';
    });
    if (typeof window.syncClaimProjectLock === 'function') window.syncClaimProjectLock();
}
(function(){
    let idx = 0;
    const body = document.getElementById('claimSuppliersBody');
    const tpl = document.getElementById('claimSupplierTpl').innerHTML;
    const existing = @json(array_values(old('supplier_lines', []) ?: []));
    const draftKey = @json('claim.create.'.auth()->id());
    if (window.emdadSupplierCredit) {
        window.emdadSupplierCredit.map = @json($suppliers->mapWithKeys(fn ($supplier) => [(string) $supplier->id => $supplier->creditBalance()]));
    }
    if (window.emdadSupplierShortfall) {
        window.emdadSupplierShortfall.map = @json($suppliers->mapWithKeys(fn ($supplier) => [(string) $supplier->id => $supplier->shortfallBalance()]));
    }
    const url = new URL(window.location.href);
    const startFresh = url.searchParams.get('fresh') === '1';
    if (startFresh && window.emdadDraft) {
        window.emdadDraft.clear(draftKey);
        url.searchParams.delete('fresh');
        const q = url.searchParams.toString();
        history.replaceState({}, '', url.pathname + (q ? '?' + q : '') + url.hash);
    }
    function bindRow(row){
        const sel = row.querySelector('.claim-supplier');
        function fillBank(){
            const opt = sel.options[sel.selectedIndex];
            row.querySelector('.cs-beneficiary').textContent = (opt && opt.dataset.beneficiary) ? opt.dataset.beneficiary : '—';
            row.querySelector('.cs-bank').textContent = (opt && opt.dataset.bank) ? opt.dataset.bank : '—';
            row.querySelector('.cs-account').textContent = (opt && opt.dataset.account) ? opt.dataset.account : '—';
        }
        sel.addEventListener('change', function () {
            fillBank();
            if (window.emdadSupplierShortfall) window.emdadSupplierShortfall.applyRow(row, true);
            if (window.emdadSupplierCredit) window.emdadSupplierCredit.notify(row);
            sumSuppliers();
        });
        if (window.jQuery) jQuery(sel).on('change', function () {
            fillBank();
            if (window.emdadSupplierShortfall) window.emdadSupplierShortfall.applyRow(row, true);
            if (window.emdadSupplierCredit) window.emdadSupplierCredit.notify(row);
            sumSuppliers();
        });
        const completion = row.querySelector('.claim-completion');
        if (completion) {
            completion.addEventListener('change', function () {
                if (window.emdadSupplierShortfall) window.emdadSupplierShortfall.applyRow(row, completion.checked);
                sumSuppliers();
            });
        }
        row.querySelector('.claim-amt').addEventListener('input', sumSuppliers);
        row.querySelector('.cs-remove').addEventListener('click', function(){ row.remove(); sumSuppliers(); });
        if (window.enhanceSelects) window.enhanceSelects(row);
        fillBank();
    }
    function addRow(preset){
        body.insertAdjacentHTML('beforeend', tpl.replaceAll('__i__', idx++));
        const row = body.lastElementChild;
        if (preset) {
            row.querySelector('.claim-supplier').value = preset.supplier_id || '';
            row.querySelector('[name*="[description]"]').value = preset.description || '';
            row.querySelector('.claim-amt').value = preset.amount || '';
        }
        bindRow(row);
        if (preset && preset.supplier_id && window.jQuery) {
            jQuery(row.querySelector('.claim-supplier')).val(String(preset.supplier_id)).trigger('change');
        }
        sumSuppliers();
        window.syncClaimProjectLock();
        return row;
    }
    function warnProject(){
        if (window.toastr) toastr.warning('اختر المشروع أولاً');
    }
    window.syncClaimProjectLock = function () {
        const type = claimType();
        const ready = projectReady();
        const pane = document.getElementById('suppliersPane');
        pane.classList.toggle('is-locked', type === 'suppliers' && !ready);
        document.getElementById('claimProjectFirst').classList.toggle('d-none', ready);
        document.getElementById('claimSuppliersHint').classList.toggle('d-none', type === 'suppliers' && !ready);
        ['addClaimSupplier', 'openClaimSupplierModal'].forEach(function (id) {
            const btn = document.getElementById(id);
            if (btn) btn.disabled = type === 'suppliers' && !ready;
        });
        const addExpBtn = document.querySelector('[data-bs-target="#claimExpenseModal"]');
        if (addExpBtn) addExpBtn.disabled = !ready;
        document.querySelectorAll('#claimSuppliersBody .claim-supplier, #claimSuppliersBody .claim-amt, #claimSuppliersBody [name*="[description]"]').forEach(function (el) {
            el.disabled = type !== 'suppliers' || !ready;
            if (window.jQuery && el.classList.contains('claim-supplier')) {
                jQuery(el).prop('disabled', el.disabled);
            }
        });
    };
    document.getElementById('addClaimSupplier').addEventListener('click', function(){
        if (claimType() === 'suppliers' && !projectReady()) { warnProject(); return; }
        addRow();
    });
    document.getElementById('openClaimSupplierModal').addEventListener('click', function () {
        if (!projectReady()) { warnProject(); return; }
        const el = document.getElementById('claimSupplierModal');
        ((bootstrap.Modal.getInstance && bootstrap.Modal.getInstance(el)) || new bootstrap.Modal(el)).show();
    });
    window.addClaimSupplierRow = addRow;

    let eidx = 0;
    const expBody = document.getElementById('claimExpensesBody');
    const expTpl = document.getElementById('claimExpenseTpl').innerHTML;
    const existingExp = @json(array_values(old('expense_lines', []) ?: []));
    function addExpense(preset){
        expBody.insertAdjacentHTML('beforeend', expTpl.replaceAll('__i__', eidx++));
        const row = expBody.lastElementChild;
        if (preset) {
            row.querySelector('[name*="[id]"]').value = preset.id || '';
            row.querySelector('[name*="[title]"]').value = preset.title || '';
            row.querySelector('.claim-exp-amt').value = preset.amount || '';
            const ben = row.querySelector('[name*="[beneficiary_name]"]');
            const acc = row.querySelector('[name*="[account_number]"]');
            const bank = row.querySelector('[name*="[bank_name]"]');
            if (ben) ben.value = preset.beneficiary || preset.beneficiary_name || '';
            if (acc) acc.value = preset.account || preset.account_number || '';
            const bankVal = preset.bank || preset.bank_name || '';
            if (bank && bankVal) {
                bank.value = bankVal;
                if (window.jQuery) jQuery(bank).val(bankVal).trigger('change');
            }
            if (preset.id) {
                row.querySelector('[name*="[title]"]').readOnly = true;
                row.querySelector('.claim-exp-amt').readOnly = true;
            }
        }
        if (window.enhanceSelects) window.enhanceSelects(row);
        row.querySelector('.claim-exp-amt').addEventListener('input', sumSuppliers);
        row.querySelector('.ce-remove').addEventListener('click', function(){ row.remove(); sumSuppliers(); });
        sumSuppliers();
    }
    document.getElementById('ceSave').addEventListener('click', function () {
        const title = document.getElementById('ceTitle').value.trim();
        const amount = document.getElementById('ceAmount').value;
        if (!title || !amount) { toastr.error('أدخل بيان المصروف والمبلغ.'); return; }
        addExpense({
            title: title,
            amount: amount,
            beneficiary: document.getElementById('ceBeneficiary')?.value || '',
            bank: document.getElementById('ceBank')?.value || '',
            account: document.getElementById('ceAccount')?.value || ''
        });
        bootstrap.Modal.getInstance(document.getElementById('claimExpenseModal')).hide();
        document.getElementById('ceTitle').value = '';
        document.getElementById('ceAmount').value = '';
        if (document.getElementById('ceBeneficiary')) document.getElementById('ceBeneficiary').value = '';
        if (document.getElementById('ceAccount')) document.getElementById('ceAccount').value = '';
        if (window.jQuery) jQuery('#ceBank').val('').trigger('change');
        else if (document.getElementById('ceBank')) document.getElementById('ceBank').value = '';
    });
    document.querySelectorAll('.add-saved-expense').forEach(function (btn) {
        btn.addEventListener('click', function () {
            addExpense({
                id: btn.dataset.id,
                title: btn.dataset.title,
                amount: btn.dataset.amount,
                beneficiary: btn.dataset.beneficiary,
                bank: btn.dataset.bank,
                account: btn.dataset.account
            });
            btn.disabled = true;
        });
    });
    function collectClaimDraft() {
        const suppliers = [];
        document.querySelectorAll('#claimSuppliersBody .claim-sup-row').forEach(function (row) {
            suppliers.push({
                supplier_id: row.querySelector('.claim-supplier')?.value || '',
                description: row.querySelector('[name*="[description]"]')?.value || '',
                amount: row.querySelector('.claim-amt')?.value || ''
            });
        });
        const expenses = [];
        document.querySelectorAll('#claimExpensesBody .claim-exp-row').forEach(function (row) {
            expenses.push({
                id: row.querySelector('[name*="[id]"]')?.value || '',
                title: row.querySelector('[name*="[title]"]')?.value || '',
                amount: row.querySelector('.claim-exp-amt')?.value || '',
                beneficiary: row.querySelector('[name*="[beneficiary_name]"]')?.value || '',
                bank: row.querySelector('[name*="[bank_name]"]')?.value || '',
                account: row.querySelector('[name*="[account_number]"]')?.value || ''
            });
        });
        return {
            stamp: 0,
            type: claimType(),
            claim_date: document.querySelector('[name="claim_date"]')?.value || '',
            project_id: document.getElementById('claimProject')?.value || '',
            notes: document.querySelector('#claimForm [name="notes"]')?.value || '',
            amount: document.querySelector('#fundingPane [name="amount"]')?.value || '',
            related_claim_id: document.getElementById('relatedClaim')?.value || '',
            profit_percent: document.querySelector('[name="profit_percent"]')?.value || '',
            settle_now: document.getElementById('settleNow')?.checked ? 1 : 0,
            received_amount: document.querySelector('[name="received_amount"]')?.value || '',
            suppliers: suppliers,
            expenses: expenses
        };
    }

    let suppliersToLoad = Array.isArray(existing) ? existing : [];
    let expensesToLoad = Array.isArray(existingExp) ? existingExp : [];
    if (!startFresh && !suppliersToLoad.length && window.emdadDraft) {
        const draft = window.emdadDraft.unpack(draftKey);
        if (draft) {
            if (draft.type) {
                const typeEl = document.querySelector('input[name="type"][value="' + draft.type + '"]');
                if (typeEl) typeEl.checked = true;
            }
            if (draft.claim_date) document.querySelector('[name="claim_date"]').value = draft.claim_date;
            if (draft.project_id) {
                const p = document.getElementById('claimProject');
                if (p) p.value = draft.project_id;
            }
            if (draft.notes) {
                const n = document.querySelector('#claimForm [name="notes"]');
                if (n) n.value = draft.notes;
            }
            if (draft.amount) {
                const a = document.querySelector('#fundingPane [name="amount"]');
                if (a) a.value = draft.amount;
            }
            if (draft.related_claim_id) {
                const r = document.getElementById('relatedClaim');
                if (r) r.value = draft.related_claim_id;
            }
            if (draft.profit_percent != null && draft.profit_percent !== '') {
                const pft = document.querySelector('[name="profit_percent"]');
                if (pft) pft.value = draft.profit_percent;
            }
            if (draft.settle_now) {
                document.getElementById('settleNow').checked = true;
                document.getElementById('receivedNowBox').classList.remove('d-none');
            }
            if (draft.received_amount) document.querySelector('[name="received_amount"]').value = draft.received_amount;
            if (draft.suppliers && draft.suppliers.length) {
                const filled = draft.suppliers.filter(function (s) {
                    return s && (s.supplier_id || s.amount || s.description);
                });
                if (filled.length) suppliersToLoad = filled;
            }
            if (draft.expenses && draft.expenses.length) expensesToLoad = draft.expenses;
        }
    }
    if (window.jQuery) {
        const p = document.getElementById('claimProject');
        if (p && p.value) jQuery(p).val(p.value).trigger('change');
    }
    toggleClaimType();
    if (suppliersToLoad.length) suppliersToLoad.forEach(addRow);
    else if (claimType() !== 'expenses') addRow();
    if (expensesToLoad.length) expensesToLoad.forEach(addExpense);
    window.syncClaimProjectLock();
    if (window.emdadDraft) window.emdadDraft.bind(document.getElementById('claimForm'), draftKey, collectClaimDraft);

    document.getElementById('claimProject').addEventListener('change', window.syncClaimProjectLock);
    if (window.jQuery) jQuery('#claimProject').on('change', window.syncClaimProjectLock);

    if (window.jQuery) {
        jQuery(document).on('select2:opening', '.claim-supplier', function (e) {
            if (claimType() === 'suppliers' && !projectReady()) {
                e.preventDefault();
                warnProject();
            }
        });
    }

    document.getElementById('csSave').addEventListener('click', function () {
        $.post('{{ route('quick.suppliers') }}', {
            name: $('#csName').val(),
            category_id: $('#csCategory').val(),
            beneficiary_name: $('#csBeneficiary').val(),
            phone: $('#csPhone').val(),
            bank_name: $('#csBank').val(),
            account_number: $('#csAccount').val(),
            referred_by: $('#csReferred').val()
        }).done(function (res) {
            document.querySelectorAll('.claim-supplier').forEach(function (select) {
                const opt = new Option(res.text, res.id, false, false);
                opt.dataset.bank = res.bank_name || '';
                opt.dataset.account = res.account_number || '';
                opt.dataset.beneficiary = res.beneficiary_name || '';
                opt.dataset.credit = '0';
                select.append(opt);
            });
            const last = document.querySelector('#claimSuppliersBody .claim-sup-row:last-child .claim-supplier');
            if (last) {
                last.value = res.id;
                $(last).val(res.id).trigger('change');
            }
            bootstrap.Modal.getInstance(document.getElementById('claimSupplierModal')).hide();
            $('#csName,#csBeneficiary,#csPhone,#csAccount,#csReferred').val('');
            $('#csCategory,#csBank').val('').trigger('change');
            toastr.success(res.message);
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'تعذر الحفظ';
            if (Array.isArray(msg)) msg = msg[0];
            toastr.error(msg);
        });
    });
})();
document.getElementById('settleNow').addEventListener('change', function () {
    document.getElementById('receivedNowBox').classList.toggle('d-none', !this.checked);
});
document.querySelectorAll('input[name="type"]').forEach(function (el) {
    el.addEventListener('change', toggleClaimType);
});
document.getElementById('claimForm').addEventListener('submit', function (e) {
    if (claimType() !== 'expenses') return;
    if (!document.querySelector('#claimExpensesBody .claim-exp-row')) {
        e.preventDefault();
        toastr.error('أضف مصروفاً واحداً على الأقل لمطالبة المصروفات.');
    }
});
</script>
@endpush
