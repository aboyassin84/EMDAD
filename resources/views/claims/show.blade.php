@extends('layouts.app')
@section('title', $claim->number)

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('claims.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">مطالبة {{ $claim->typeLabel() }} {{ $claim->number }}</h4>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-outline-light btn-sm">مستندات المطالبة</a>
            <a href="{{ route('claims.print', $claim) }}" class="btn btn-warning btn-sm" target="_blank">طباعة المطالبة</a>
            @if ($claim->purchaseInvoice?->hasReturns())
                <a href="{{ route('invoices.return-handover', $claim->purchaseInvoice) }}" class="btn btn-outline-warning btn-sm" target="_blank">محضر استلام المرتجع</a>
            @endif
            @can('تعديل')
                @unless ($claim->isSettled())
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#settleModal">تأكيد الاستلام</button>
                @endunless
                @if ($claim->canUnsettle())
                    <form method="POST" action="{{ route('claims.unsettle', $claim) }}" class="d-inline" data-confirm-title="التراجع عن تأكيد الاستلام">
                        @csrf
                        <button class="btn btn-outline-warning btn-sm">تراجع عن الاستلام</button>
                    </form>
                @endif
                @if ($claim->canDelete())
                    <form method="POST" action="{{ route('claims.destroy', $claim) }}" class="d-inline" data-confirm-title="تأكيد حذف المطالبة بالكامل">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">حذف المطالبة</button>
                    </form>
                @endif
            @endcan
            @can('purchase_invoices.create')
                @if ($claim->isSuppliers() && $claim->isSettled() && ! $claim->purchaseInvoice && $claim->needsPurchaseInvoice())
                    <a href="{{ route('invoices.create', ['claim' => $claim->id]) }}" class="btn btn-primary btn-sm">إضافة فاتورة هذه المطالبة</a>
                @elseif ($claim->isSuppliers() && $claim->isSettled() && ! $claim->needsPurchaseInvoice())
                    <span class="badge bg-info">استكمال فرق سعر — بدون فاتورة أصناف أو محضر</span>
                @endif
            @endcan
        </div>
    </div>
    @include('partials.alerts')

    <div class="claim-hero">
        <div class="claim-hero-amt">
            <div class="label">قيمة المطالبة</div>
            <div class="value" id="claimHeroAmount">@money($claim->total_cost)</div>
            <div class="hint">المبلغ المطالب به</div>
        </div>
        <div class="claim-hero-grid">
            <div class="claim-stat">
                <div class="k">المشروع</div>
                <div class="v">{{ $claim->project->name ?? '—' }}</div>
            </div>
            <div class="claim-stat">
                <div class="k">تاريخ المطالبة</div>
                <div class="v">{{ $claim->claim_date->format('Y-m-d') }}</div>
            </div>
            <div class="claim-stat">
                <div class="k">الحالة</div>
                <div class="v">
                    @if ($claim->isSettled())
                        <span class="badge bg-success fs-6">مستلمة</span>
                    @else
                        <span class="badge bg-info text-dark fs-6">صادرة</span>
                    @endif
                </div>
            </div>
            <div class="claim-stat">
                @if ($claim->isSettled())
                    <div class="k">المبلغ المستلم</div>
                    <div class="v">@money($claim->received_amount ?? $claim->total_cost)</div>
                @elseif ($claim->isSuppliers())
                    <div class="k">عدد الموردين</div>
                    <div class="v">{{ $claim->suppliers->count() }}</div>
                @elseif ($claim->isInvoices())
                    <div class="k">عدد الفواتير</div>
                    <div class="v">{{ $claim->invoices->count() }}</div>
                @elseif ($claim->isExpenses())
                    <div class="k">عدد المصروفات</div>
                    <div class="v">{{ $claim->expenses->count() }}</div>
                @else
                    <div class="k">الغرض</div>
                    <div class="v">تمويل الخزينة</div>
                @endif
            </div>
        </div>
    </div>

    @if ($claim->isFunding())
        <div class="claim-note">
            <span class="ico"><i class="fas fa-sack-dollar"></i></span>
            <div>
                مطالبة تمويل لإيداع مبلغ في خزينة الشركة. عند الاستلام سجّل المبلغ الفعلي حتى لو اختلف عن المطالب به.
                @if ($claim->treasury_deposit_id)
                    <div class="mt-1">تم الربط بإيداع الخزينة رقم <strong>{{ $claim->deposit->number ?? $claim->treasury_deposit_id }}</strong>.</div>
                @endif
            </div>
        </div>
    @elseif ($claim->isSuppliers())
        <div class="claim-note">
            <span class="ico"><i class="fas fa-truck"></i></span>
            <div>
                1) اطبع المطالبة وسلّمها للإدارة. 2) بعد استلام الفلوس أكّد الاستلام. 3) بعد الشراء أضف فاتورة المطالبة وارفع فاتورة وتحويل كل مورد من صفحة المستندات.
                @if ($claim->treasury_deposit_id)
                    <div class="mt-1">تم الربط بإيداع الخزينة رقم <strong>{{ $claim->deposit->number ?? $claim->treasury_deposit_id }}</strong>.</div>
                @endif
            </div>
        </div>
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">موردو المطالبة — المبلغ الصافي للتحويل</div>
            @if ($claim->canEditSuppliers())
                <form method="POST" action="{{ route('claims.suppliers.update', $claim) }}" id="claimSuppliersForm" data-confirm-title="تأكيد تعديل موردي المطالبة">
                    @csrf @method('PUT')
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th><th>المورد</th><th>المصرف</th><th>رقم الحساب</th><th>اسم المستفيد</th><th>البيان</th><th>أصل المبلغ</th><th>الصافي للتحويل</th><th>رصيد مرتجع متاح</th><th></th>
                                </tr>
                            </thead>
                            <tbody id="claimSuppliersBody">
                                @foreach ($claim->suppliers as $i => $row)
                                    <tr class="claim-sup-row">
                                        <td class="cs-num">{{ $loop->iteration }}</td>
                                        <td class="fw-bold">
                                            {{ $row->supplier_name }}
                                            <input type="hidden" name="supplier_lines[{{ $i }}][id]" value="{{ $row->id }}">
                                            <input type="hidden" name="supplier_lines[{{ $i }}][supplier_id]" value="{{ $row->supplier_id }}" class="claim-supplier-id" data-credit="{{ ($row->supplier?->creditBalance() ?? 0) + (float) $row->credit_applied }}" data-shortfall="{{ ($row->supplier?->shortfallBalance() ?? 0) + ($row->isCompletion() ? (float) $row->amount : 0) }}">
                                        </td>
                                        <td>{{ $row->bank_name ?: '—' }}</td>
                                        <td>{{ $row->account_number ?: '—' }}</td>
                                        <td>{{ $row->beneficiary_name ?: '—' }}</td>
                                        <td>
                                            <input type="text" name="supplier_lines[{{ $i }}][description]" class="form-control form-control-sm" value="{{ $row->description }}">
                                            <div class="small text-warning fw-bold mt-1 claim-credit-note {{ (float) $row->credit_applied > 0 ? '' : 'd-none' }}">
                                                @if ((float) $row->credit_applied > 0)
                                                    أصل المبلغ @money($row->amount) − مرتجع @money($row->credit_applied) = صافي تحويل @money($row->netAmount())
                                                @endif
                                            </div>
                                            <div class="small text-info fw-bold mt-1 claim-shortfall-note {{ $row->isCompletion() ? '' : 'd-none' }}">
                                                @if ($row->isCompletion())
                                                    استكمال فرق سعر{{ $row->shortfall?->sourceClaim?->number ? ' عن '.$row->shortfall->sourceClaim->number : '' }} — بدون كمية في المحضر
                                                @endif
                                            </div>
                                            <label class="form-check mt-1 claim-completion-wrap {{ ($row->supplier?->shortfallBalance() ?? 0) + ($row->isCompletion() ? (float) $row->amount : 0) > 0.0005 ? '' : 'd-none' }}">
                                                <input type="hidden" name="supplier_lines[{{ $i }}][is_completion]" value="0">
                                                <input type="checkbox" class="form-check-input claim-completion" name="supplier_lines[{{ $i }}][is_completion]" value="1" @checked($row->isCompletion())>
                                                <span class="form-check-label">استكمال الفرق السابق</span>
                                            </label>
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" min="0.001" name="supplier_lines[{{ $i }}][amount]" class="form-control form-control-sm claim-amt" value="{{ $row->amount }}" required>
                                            <input type="hidden" name="supplier_lines[{{ $i }}][credit_applied]" class="claim-credit" value="{{ $row->credit_applied }}">
                                        </td>
                                        <td class="fw-bold claim-net">@money($row->netAmount())</td>
                                        <td>@money(($row->supplier?->creditBalance() ?? 0) + (float) $row->credit_applied)</td>
                                        <td>
                                            <button form="del-sup-{{ $row->id }}" class="btn btn-sm btn-outline-danger">حذف</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-emdad-save"><i class="fas fa-floppy-disk"></i> حفظ تعديلات الموردين</button>
                            @can('تعديل')
                                @if ($claim->canAddSuppliers())
                                    <button type="button" class="btn btn-success" id="addClaimSupplier">إضافة مورد آخر</button>
                                    <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#claimSupplierModal">مورد غير مسجّل</button>
                                @endif
                            @endcan
                        </div>
                        <div class="fw-bold">إجمالي الموردين: <span id="cCost">@money($claim->supplierTotal())</span></div>
                    </div>
                </form>
                @foreach ($claim->suppliers as $row)
                    <form id="del-sup-{{ $row->id }}" method="POST" action="{{ route('claims.suppliers.destroy', [$claim, $row]) }}" data-confirm-title="تأكيد حذف المورد من المطالبة">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
                @if ($claim->canAddSuppliers())
                    <template id="claimSupplierTpl">
                        <tr class="claim-sup-row claim-sup-new">
                            <td class="cs-num">+</td>
                            <td>
                                <select name="supplier_lines[__i__][supplier_id]" class="form-select claim-supplier claim-supplier-id" required>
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
                                <input type="text" name="supplier_lines[__i__][description]" class="form-control form-control-sm" placeholder="عرض / أصناف">
                                <div class="small text-warning fw-bold mt-1 claim-credit-note d-none"></div>
                                <div class="small text-info fw-bold mt-1 claim-shortfall-note d-none"></div>
                                <label class="form-check mt-1 claim-completion-wrap d-none">
                                    <input type="hidden" name="supplier_lines[__i__][is_completion]" value="0">
                                    <input type="checkbox" class="form-check-input claim-completion" name="supplier_lines[__i__][is_completion]" value="1">
                                    <span class="form-check-label">استكمال الفرق السابق</span>
                                </label>
                            </td>
                            <td>
                                <input type="number" step="0.001" min="0.001" name="supplier_lines[__i__][amount]" class="form-control form-control-sm claim-amt" required placeholder="أصل الفاتورة">
                                <input type="hidden" name="supplier_lines[__i__][credit_applied]" class="claim-credit" value="0">
                            </td>
                            <td class="fw-bold claim-net">0.000</td>
                            <td class="cs-credit text-muted">—</td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger cs-remove">حذف</button></td>
                        </tr>
                    </template>
                @endif
                @include('claims.partials.return-sources')
            @else
                @php $showCredit = $claim->hasReturnCredit(); @endphp
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th><th>المورد</th><th>المصرف</th><th>رقم الحساب</th><th>اسم المستفيد</th><th>البيان</th>
                                @if ($showCredit)
                                    <th>أصل المبلغ</th>
                                    <th>مرتجع</th>
                                @endif
                                <th>الصافي للتحويل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($claim->suppliers as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-bold">{{ $row->supplier_name }}@if ($row->isCompletion()) <span class="badge bg-info">استكمال</span>@endif</td>
                                    <td>{{ $row->bank_name ?: '—' }}</td>
                                    <td>{{ $row->account_number ?: '—' }}</td>
                                    <td>{{ $row->beneficiary_name ?: '—' }}</td>
                                    <td>{{ $row->description ?: '—' }}</td>
                                    @if ($showCredit)
                                        <td>@money($row->amount)</td>
                                        <td>{{ (float) $row->credit_applied > 0 ? \App\Support\Money::format($row->credit_applied) : '—' }}</td>
                                    @endif
                                    <td class="fw-bold">@money($row->netAmount())</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('claims.partials.return-sources')
            @endif
        </div>
        @include('claims.partials.expenses-panel')
        @if ($claim->purchaseInvoice)
            @php $linked = $claim->purchaseInvoice; @endphp
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">فاتورة المطالبة</div>
                <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        الفاتورة <a href="{{ route('invoices.show', $linked) }}" class="fw-bold">{{ $linked->number }}</a>
                        — الإجمالي الأصلي <strong>@money($linked->total_cost)</strong>
                    </div>
                    <a href="{{ route('invoices.show', $linked) }}" class="btn btn-sm btn-info text-white">عرض الفاتورة</a>
                    <a href="{{ route('invoices.handover', $linked) }}" class="btn btn-sm btn-outline-dark">محضر التسليم</a>
                </div>
            </div>
            @if ($linked->hasPendingHandover())
                <div class="alert alert-warning fw-bold">
                    متبقّي استلام {{ $linked->pendingHandoverItems()->count() }} صنف على هذه الفاتورة.
                    <a href="{{ route('invoices.handover', $linked) }}">طباعة محضر للمتبقّي</a>
                </div>
            @endif
            @if ($linked->notableShortfalls()->isNotEmpty())
                <div class="alert alert-info fw-bold">
                    فُتح استكمال لاحق:
                    @foreach ($linked->notableShortfalls() as $gap)
                        {{ $gap->supplier?->name ?? 'مورد' }} بفارق @money($gap->amount){{ $loop->last ? '' : '، ' }}
                    @endforeach
                </div>
            @elseif ($linked->mismatchesClaim())
                <div class="alert alert-warning fw-bold">
                    تنبيه: أصل أصناف الفاتورة (@money($linked->originalGoodsCost())) غير مساوٍ لأصل مبالغ توريد الموردين في المطالبة (@money($claim->goodsSupplierTotal())).
                    @if ($linked->canAmendItems())
                        <a href="{{ route('invoices.edit', $linked) }}" class="btn btn-sm btn-dark ms-2">إكمال الأصناف</a>
                    @endif
                </div>
            @endif
        @endif
    @elseif ($claim->isExpenses())
        <div class="claim-note">
            <span class="ico"><i class="fas fa-receipt"></i></span>
            <div>
                مطالبة مصروفات مستقلة: اطبعها للإدارة ثم أكّد الاستلام بعد التحصيل. قيمتها تدخل إجماليات المطالبات.
                @if ($claim->relatedClaim)
                    <div class="mt-1">مرتبطة بالمطالبة <a href="{{ route('claims.show', $claim->relatedClaim) }}">{{ $claim->relatedClaim->number }}</a>.</div>
                @endif
            </div>
        </div>
        @include('claims.partials.expenses-panel')
    @elseif ($claim->isInvoices())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">فواتير المطالبة</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th><th>الفاتورة</th><th>المشروع</th><th>المورد</th><th>الإجمالي الأصلي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claim->invoices as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><a href="{{ route('invoices.show', $row->invoice) }}">{{ $row->invoice->number ?? '—' }}</a></td>
                                <td>{{ $row->invoice->project->name ?? '—' }}</td>
                                <td>{{ $row->invoice?->suppliersLabel() ?? '—' }}</td>
                                <td>@money($row->frozen_total_cost)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @endif

    @if ($claim->notes)
        <div class="claim-note">
            <span class="ico"><i class="fas fa-note-sticky"></i></span>
            <div>{{ $claim->notes }}</div>
        </div>
    @endif

    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head d-flex justify-content-between align-items-center">
            <span>مستندات المطالبة</span>
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-sm btn-warning">فتح صفحة المستندات</a>
        </div>
        <div class="p-3">
            @php $gaps = $claim->attachmentGaps(); @endphp
            @if ($gaps !== [])
                <div class="text-danger fw-bold mb-2">ناقص: {{ implode('، ', $gaps) }}</div>
            @else
                <div class="text-muted mb-2">ارفع المطالبة الأصلية والمحضر الموقع@if ($claim->purchaseInvoice?->hasReturns()) ومحضر استلام المرتجع الموقع@endif وفاتورة وتحويل كل مورد من صفحة المستندات.</div>
            @endif
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-dark">إدارة كل المستندات من مكان واحد</a>
        </div>
    </div>
</div>

@unless ($claim->isSettled())
<div class="modal fade" id="settleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('claims.settle', $claim) }}" enctype="multipart/form-data" data-confirm-title="تأكيد استلام مبلغ المطالبة">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">المبلغ المستلم فعلياً</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>المبلغ المطالب به: <strong>@money($claim->total_cost)</strong></p>
                    <label class="form-label">المبلغ الذي استلمته</label>
                    <input type="number" step="0.001" min="0.001" name="received_amount" class="form-control form-control-lg" value="{{ $claim->total_cost }}" required>
                    <div class="form-text">يمكن أن يكون أكبر أو أصغر من المطالبة (مثال: طالبت بـ 100 واستلمت 80 أو 120). المستندات تُرفع من صفحة مستندات المطالبة بعد التأكيد.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button class="btn btn-success">تأكيد الاستلام وإيداع الخزينة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endunless

@if ($claim->canAddSuppliers())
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
@endif

@if (auth()->user()?->can('تعديل') && $claim->canEditExpenses())
@push('scripts')
<script>
function moneyExp(n){ return (Math.round(n*1000)/1000).toFixed(3); }
function sumClaimExpenses(){
    let t = 0;
    document.querySelectorAll('#claimExpensesBody .claim-exp-amt').forEach(function (el) { t += parseFloat(el.value) || 0; });
    const el = document.getElementById('eCost');
    if (el) el.textContent = moneyExp(t);
}
(function () {
    const body = document.getElementById('claimExpensesBody');
    const tplEl = document.getElementById('claimExpenseTpl');
    if (!body || !tplEl) return;
    const tpl = tplEl.innerHTML;
    let idx = {{ $claim->expenses->count() }};

    function numberRows() {
        body.querySelectorAll('.ce-num').forEach(function (cell, i) { cell.textContent = i + 1; });
    }

    function bindRow(row) {
        row.querySelector('.claim-exp-amt')?.addEventListener('input', sumClaimExpenses);
        row.querySelector('.ce-remove')?.addEventListener('click', function () { row.remove(); numberRows(); sumClaimExpenses(); });
        if (window.enhanceSelects) window.enhanceSelects(row);
    }

    function addExpense(preset) {
        body.insertAdjacentHTML('beforeend', tpl.replaceAll('__i__', idx++));
        const row = body.lastElementChild;
        if (preset) {
            const idEl = row.querySelector('.claim-exp-id');
            if (idEl && preset.id) idEl.value = preset.id;
            const title = row.querySelector('[name*="[title]"]');
            const amt = row.querySelector('.claim-exp-amt');
            const ben = row.querySelector('[name*="[beneficiary_name]"]');
            const acc = row.querySelector('[name*="[account_number]"]');
            const bank = row.querySelector('[name*="[bank_name]"]');
            if (title) title.value = preset.title || '';
            if (amt) amt.value = preset.amount || '';
            if (ben) ben.value = preset.beneficiary || preset.beneficiary_name || '';
            if (acc) acc.value = preset.account || preset.account_number || '';
            const bankVal = preset.bank || preset.bank_name || '';
            if (bank && bankVal) {
                bank.value = bankVal;
                if (window.jQuery) jQuery(bank).val(bankVal).trigger('change');
            }
            if (preset.id && title) title.readOnly = true;
            if (preset.id && amt) amt.readOnly = true;
        }
        bindRow(row);
        numberRows();
        sumClaimExpenses();
    }

    document.getElementById('addClaimExpense')?.addEventListener('click', function () { addExpense(); });
    document.querySelectorAll('#claimExpensesBody .claim-exp-amt').forEach(function (el) { el.addEventListener('input', sumClaimExpenses); });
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
})();
</script>
@endpush
@endif

@if ($claim->canEditSuppliers())
@push('scripts')
<script>
function money(n){ return (Math.round(n*1000)/1000).toFixed(3); }
function moneyComma(n){
    const parts = money(n).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return parts.join('.');
}
function sumSuppliers(){
    const t = window.emdadSupplierCredit ? window.emdadSupplierCredit.applyAll() : 0;
    const el = document.getElementById('cCost');
    if (el) el.textContent = moneyComma(t);
    const hero = document.getElementById('claimHeroAmount');
    if (hero) hero.textContent = moneyComma(t);
}
(function () {
    const body = document.getElementById('claimSuppliersBody');
    const tplEl = document.getElementById('claimSupplierTpl');
    if (!body) return;
    const tpl = tplEl ? tplEl.innerHTML : '';
    let idx = {{ $claim->suppliers->count() }};
    @php
        $creditMap = [];
        foreach ($suppliers as $supplier) {
            $creditMap[(string) $supplier->id] = $supplier->creditBalance();
        }
        foreach ($claim->suppliers as $row) {
            $sid = (string) $row->supplier_id;
            $creditMap[$sid] = ($row->supplier?->creditBalance() ?? 0) + (float) $row->credit_applied;
        }
    @endphp
    if (window.emdadSupplierCredit) {
        window.emdadSupplierCredit.map = @json($creditMap);
    }
    @php
        $shortfallMap = [];
        foreach ($suppliers as $supplier) {
            $shortfallMap[(string) $supplier->id] = $supplier->shortfallBalance();
        }
        foreach ($claim->suppliers as $row) {
            $sid = (string) $row->supplier_id;
            $shortfallMap[$sid] = ($row->supplier?->shortfallBalance() ?? 0) + ($row->isCompletion() ? (float) $row->amount : 0);
        }
    @endphp
    if (window.emdadSupplierShortfall) {
        window.emdadSupplierShortfall.map = @json($shortfallMap);
    }

    function usedIds() {
        return [].map.call(document.querySelectorAll('.claim-supplier-id'), function (el) {
            return String(el.value || '');
        }).filter(Boolean);
    }

    function bindRow(row) {
        const sel = row.querySelector('.claim-supplier');
        function fillBank() {
            const opt = sel.options[sel.selectedIndex];
            row.querySelector('.cs-beneficiary').textContent = (opt && opt.dataset.beneficiary) ? opt.dataset.beneficiary : '—';
            row.querySelector('.cs-bank').textContent = (opt && opt.dataset.bank) ? opt.dataset.bank : '—';
            row.querySelector('.cs-account').textContent = (opt && opt.dataset.account) ? opt.dataset.account : '—';
            const creditCell = row.querySelector('.cs-credit');
            if (creditCell) creditCell.textContent = (opt && opt.dataset.credit) ? money(parseFloat(opt.dataset.credit) || 0) : '—';
        }
        function onSupplierChange() {
            fillBank();
            if (window.emdadSupplierShortfall) window.emdadSupplierShortfall.applyRow(row, true);
            if (window.emdadSupplierCredit) window.emdadSupplierCredit.notify(row);
            sumSuppliers();
        }
        sel.addEventListener('change', onSupplierChange);
        if (window.jQuery) jQuery(sel).on('change', onSupplierChange);
        const completion = row.querySelector('.claim-completion');
        if (completion) {
            completion.addEventListener('change', function () {
                if (window.emdadSupplierShortfall) window.emdadSupplierShortfall.applyRow(row, completion.checked);
                sumSuppliers();
            });
        }
        row.querySelector('.claim-amt').addEventListener('input', sumSuppliers);
        row.querySelector('.cs-remove').addEventListener('click', function () { row.remove(); numberRows(); sumSuppliers(); });
        if (window.enhanceSelects) window.enhanceSelects(row);
        fillBank();
    }

    function numberRows() {
        body.querySelectorAll('.cs-num').forEach(function (cell, i) { cell.textContent = i + 1; });
    }

    function addRow(selectId) {
        if (!tpl) return;
        body.insertAdjacentHTML('beforeend', tpl.replaceAll('__i__', idx++));
        const row = body.lastElementChild;
        const used = usedIds();
        row.querySelectorAll('.claim-supplier option').forEach(function (opt) {
            if (opt.value && used.indexOf(String(opt.value)) !== -1) opt.disabled = true;
        });
        bindRow(row);
        if (selectId) {
            const sel = row.querySelector('.claim-supplier');
            sel.value = selectId;
            if (window.jQuery) jQuery(sel).val(selectId).trigger('change');
            else sel.dispatchEvent(new Event('change'));
        }
        numberRows();
        sumSuppliers();
        row.querySelector('.claim-amt').focus();
    }

    document.getElementById('addClaimSupplier')?.addEventListener('click', function () { addRow(); });
    body.addEventListener('input', function (event) {
        if (event.target.closest('.claim-amt, .claim-completion')) sumSuppliers();
    });
    body.addEventListener('change', function (event) {
        if (event.target.closest('.claim-amt, .claim-completion, .claim-supplier')) sumSuppliers();
    });
    window.addClaimSupplierRow = addRow;

    const draftKey = @json('claim.show.'.$claim->id);
    const serverStamp = @json($claim->updated_at?->timestamp ?? 0);
    const hasOld = @json(is_array(old('supplier_lines')));
    function collectClaimShowDraft() {
        const saved = [];
        const added = [];
        body.querySelectorAll('.claim-sup-row').forEach(function (row) {
            const payload = {
                supplier_id: row.querySelector('.claim-supplier-id')?.value || row.querySelector('.claim-supplier')?.value || '',
                description: row.querySelector('[name*="[description]"]')?.value || '',
                amount: row.querySelector('.claim-amt')?.value || ''
            };
            if (row.classList.contains('claim-sup-new')) {
                added.push(payload);
            } else {
                payload.id = row.querySelector('[name*="[id]"]')?.value || '';
                saved.push(payload);
            }
        });
        return { stamp: serverStamp, saved: saved, added: added };
    }
    if (!hasOld && window.emdadDraft) {
        const draft = window.emdadDraft.unpack(draftKey, serverStamp);
        if (draft) {
            (draft.saved || []).forEach(function (item) {
                if (!item.id) return;
                const idInput = body.querySelector('input[name*="[id]"][value="' + item.id + '"]');
                const row = idInput && idInput.closest('.claim-sup-row');
                if (!row) return;
                const desc = row.querySelector('[name*="[description]"]');
                const amt = row.querySelector('.claim-amt');
                if (desc) desc.value = item.description || '';
                if (amt) amt.value = item.amount || '';
            });
            (draft.added || []).forEach(function (item) {
                addRow(item.supplier_id);
                const row = body.lastElementChild;
                if (!row) return;
                const desc = row.querySelector('[name*="[description]"]');
                const amt = row.querySelector('.claim-amt');
                if (desc) desc.value = item.description || '';
                if (amt) amt.value = item.amount || '';
            });
            sumSuppliers();
        }
    }
    const form = document.getElementById('claimSuppliersForm');
    if (form && window.emdadDraft) window.emdadDraft.bind(form, draftKey, collectClaimShowDraft);

    document.getElementById('csSave')?.addEventListener('click', function () {
        $.post(@json(route('quick.suppliers')), {
            name: $('#csName').val(),
            category_id: $('#csCategory').val(),
            beneficiary_name: $('#csBeneficiary').val(),
            phone: $('#csPhone').val(),
            bank_name: $('#csBank').val(),
            account_number: $('#csAccount').val(),
            referred_by: $('#csReferred').val()
        }).done(function (res) {
            document.querySelectorAll('.claim-supplier').forEach(function (select) {
                if ([].some.call(select.options, function (o) { return String(o.value) === String(res.id); })) return;
                const opt = new Option(res.text, res.id, false, false);
                opt.dataset.bank = res.bank_name || '';
                opt.dataset.account = res.account_number || '';
                opt.dataset.beneficiary = res.beneficiary_name || '';
                opt.dataset.credit = '0';
                select.append(opt);
            });
            addRow(res.id);
            bootstrap.Modal.getInstance(document.getElementById('claimSupplierModal'))?.hide();
            $('#csName,#csBeneficiary,#csPhone,#csAccount,#csReferred').val('');
            $('#csCategory,#csBank').val('').trigger('change');
            document.getElementById('claimSuppliersForm')?.dispatchEvent(new Event('change'));
            toastr.success(res.message);
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'تعذر الحفظ';
            if (Array.isArray(msg)) msg = msg[0];
            toastr.error(msg);
        });
    });
    sumSuppliers();
})();
</script>
@endpush
@endif
@endsection

