@extends('layouts.app')
@section('title', 'المصروفات العامة')

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-receipt me-2"></i> المصروفات العامة</h4>
        <div class="small mt-1 opacity-75">نوعان: صرف مباشر من الخزينة الآن، أو حفظ المصروف ثم إضافته داخل مطالبة موردين جديدة عند إصدارها.</div>
    </div>
    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card kpi-card kpi-navy h-100">
                <div class="card-body text-center">
                    <div class="kpi-label">رصيد الخزينة الحالي</div>
                    <div class="kpi-value text-warning">@money($balance)</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card kpi-card kpi-wine h-100">
                <div class="card-body text-center">
                    <div class="kpi-label">المصروف من الخزينة</div>
                    <div class="kpi-value">@money($paidTotal)</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-pills emdad-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-expense-btn" data-bs-toggle="pill" data-bs-target="#tab-expense" type="button">تسجيل مصروف</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-expense-history-btn" data-bs-toggle="pill" data-bs-target="#tab-expense-history" type="button">سجل المصروفات</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-expense">
            @can('إضافة')
            <div class="emdad-panel">
                <div class="emdad-panel-head">تسجيل مصروفات عامة</div>
                <div class="p-4">
                    <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" data-confirm-title="تأكيد تسجيل المصروفات">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">التاريخ</label>
                                <input type="date" name="expense_date" class="form-control" value="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-md-8 d-flex align-items-end">
                                <a href="{{ route('claims.create', ['type' => 'expenses', 'fresh' => 1]) }}" class="btn btn-outline-dark">إصدار مطالبة للمصروفات</a>
                            </div>
                        </div>

                        <template id="expenseLineTpl">
                            <tr class="expense-line">
                                <td><input type="text" name="expenses[__i__][title]" class="form-control" required placeholder="مثال: إيجار — وقود"></td>
                                <td><input type="number" step="0.001" min="0.001" name="expenses[__i__][amount]" class="form-control" required></td>
                                <td><input type="text" name="expenses[__i__][beneficiary_name]" class="form-control" placeholder="اختياري"></td>
                                <td>
                                    @include('partials.bank-select', [
                                        'name' => 'expenses[__i__][bank_name]',
                                        'value' => '',
                                        'class' => 'form-select',
                                    ])
                                </td>
                                <td><input type="text" name="expenses[__i__][account_number]" class="form-control" dir="ltr" placeholder="اختياري"></td>
                                <td><input type="text" name="expenses[__i__][notes]" class="form-control"></td>
                                <td><input type="file" name="expenses[__i__][attachments][]" class="form-control" multiple accept="image/*,.pdf"></td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger remove-expense-line"><i class="fas fa-times"></i></button></td>
                            </tr>
                        </template>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle text-center expense-lines-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th>البيان</th>
                                        <th style="min-width:120px">المبلغ</th>
                                        <th>اسم المستفيد</th>
                                        <th>المصرف</th>
                                        <th>رقم الحساب</th>
                                        <th>ملاحظات</th>
                                        <th>مرفق</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="expenseLines"></tbody>
                            </table>
                        </div>
                        <div class="mb-3">
                            <button type="button" class="btn btn-success" id="addExpenseLineBtn">
                                <i class="fas fa-plus"></i> إضافة مصروف آخر
                            </button>
                        </div>

                        <label class="pay-now-card mb-3" for="payNow">
                            <input class="form-check-input" type="checkbox" name="pay_now" value="1" id="payNow">
                            <span class="pay-now-ico"><i class="fas fa-wallet"></i></span>
                            <span>
                                <strong>صرف من الخزينة الآن</strong>
                                <span class="d-block small">صرف مباشر الآن. إن لم تحدده يُحفظ المصروف ليُضاف لاحقاً داخل مطالبة موردين جديدة فقط.</span>
                            </span>
                        </label>
                        <button class="btn btn-primary btn-lg px-4">حفظ المصروفات</button>
                    </form>
                </div>
            </div>
            @else
                <div class="alert alert-info">لا تملك صلاحية تسجيل مصروف.</div>
            @endcan
        </div>

        <div class="tab-pane fade" id="tab-expense-history">
            <div class="emdad-panel">
                <div class="emdad-panel-head d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>سجل المصروفات</span>
                    <a class="btn btn-sm btn-warning" target="_blank" href="{{ route('expenses.print', ['from' => $from, 'to' => $to]) }}">
                        <i class="fas fa-print"></i> طباعة السجل
                    </a>
                </div>
                <div class="p-3">
                    <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end mb-3" data-no-confirm>
                        <input type="hidden" name="tab" value="history">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">من تاريخ</label>
                            <input type="date" name="from" class="form-control" value="{{ $from }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">إلى تاريخ</label>
                            <input type="date" name="to" class="form-control" value="{{ $to }}" required>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary">عرض الفترة</button>
                        </div>
                    </form>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6"><div class="kpi-mini">إجمالي الفترة <strong>@money($periodTotal)</strong></div></div>
                        <div class="col-md-6"><div class="kpi-mini out">المصروف من الخزينة خلال الفترة <strong>@money($periodPaid)</strong></div></div>
                    </div>
                    <table class="table table-bordered table-striped text-center DataTable emdad-table">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>الرقم</th>
                                <th>التاريخ</th>
                                <th>البيان</th>
                                <th>المبلغ</th>
                                <th>اسم المستفيد</th>
                                <th>المصرف</th>
                                <th>رقم الحساب</th>
                                <th>الحالة</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($expenses as $expense)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $expense->number }}</td>
                                    <td>{{ $expense->expense_date->format('Y-m-d') }}</td>
                                    <td>{{ $expense->title }}</td>
                                    <td>@money($expense->amount)</td>
                                    <td>{{ $expense->beneficiary_name ?: '—' }}</td>
                                    <td>{{ $expense->bank_name ?: '—' }}</td>
                                    <td>{{ $expense->account_number ?: '—' }}</td>
                                    <td>
                                        @if ($expense->isPaid())
                                            <span class="badge bg-success">مصروف من الخزينة</span>
                                        @else
                                            <span class="badge bg-warning text-dark">غير مصروف</span>
                                        @endif
                                    </td>
                                    <td>
                                        @can('تعديل')
                                            @unless ($expense->isPaid())
                                                <form action="{{ route('expenses.pay', $expense) }}" method="POST" class="d-inline" data-confirm-title="تأكيد الصرف من الخزينة">
                                                    @csrf
                                                    <button class="btn btn-sm btn-success">صرف</button>
                                                </form>
                                            @endunless
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const tab = new URLSearchParams(window.location.search).get('tab');
    const historyBtn = document.getElementById('tab-expense-history-btn');
    if (tab === 'history' && historyBtn) new bootstrap.Tab(historyBtn).show();
    if (historyBtn) {
        historyBtn.addEventListener('shown.bs.tab', function () {
            if (window.jQuery && jQuery.fn.DataTable) {
                jQuery('#tab-expense-history .DataTable').DataTable().columns.adjust();
            }
        });
    }

    const body = document.getElementById('expenseLines');
    const addBtn = document.getElementById('addExpenseLineBtn');
    const tplEl = document.getElementById('expenseLineTpl');
    if (!body || !addBtn || !tplEl) return;

    let index = 0;
    const tpl = tplEl.innerHTML;

    function addExpenseLine() {
        body.insertAdjacentHTML('beforeend', tpl.replaceAll('__i__', index++));
        const row = body.lastElementChild;
        if (window.enhanceSelects) window.enhanceSelects(row);
        syncRemoveButtons();
    }

    function syncRemoveButtons() {
        const rows = body.querySelectorAll('.expense-line');
        rows.forEach(function (row) {
            const btn = row.querySelector('.remove-expense-line');
            if (btn) btn.disabled = rows.length === 1;
        });
    }

    body.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-expense-line');
        if (!btn || btn.disabled) return;
        btn.closest('tr').remove();
        syncRemoveButtons();
    });

    addBtn.addEventListener('click', addExpenseLine);
    addExpenseLine();
})();
</script>
@endpush
