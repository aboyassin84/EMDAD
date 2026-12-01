@extends('layouts.app')
@section('title', 'إصدار مطالبة مالية')

@section('content')
@php
    $allowed = ['invoices', 'funding', 'expenses'];
    $type = old('type', request('type'));
    if (! in_array($type, $allowed, true)) {
        $type = $invoices->isEmpty() ? 'funding' : 'invoices';
    }
@endphp
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">إصدار مطالبة مالية</h4>
        <div class="small mt-1 opacity-75">اختر نوع المطالبة ثم أكمل البيانات</div>
    </div>
    @include('partials.alerts')

    <form method="POST" action="{{ route('claims.store') }}" enctype="multipart/form-data" data-confirm-title="تأكيد إصدار المطالبة المالية">
        @csrf
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">نوع المطالبة</div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="claim-type-card type-invoices {{ $type === 'invoices' ? 'active' : '' }}">
                            <input type="radio" name="type" value="invoices" class="form-check-input" @checked($type === 'invoices')>
                            <span class="type-ico"><i class="fas fa-file-invoice"></i></span>
                            <div>
                                <strong>مطالبة فواتير</strong>
                                <div class="small text-muted">تسديد فواتير شراء بالقيمة الأصلية</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="claim-type-card type-funding {{ $type === 'funding' ? 'active' : '' }}">
                            <input type="radio" name="type" value="funding" class="form-check-input" @checked($type === 'funding')>
                            <span class="type-ico"><i class="fas fa-wallet"></i></span>
                            <div>
                                <strong>مطالبة تمويل</strong>
                                <div class="small text-muted">إضافة رصيد للخزينة قبل الشراء</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="claim-type-card type-expenses {{ $type === 'expenses' ? 'active' : '' }}">
                            <input type="radio" name="type" value="expenses" class="form-check-input" @checked($type === 'expenses')>
                            <span class="type-ico"><i class="fas fa-receipt"></i></span>
                            <div>
                                <strong>مطالبة مصروفات</strong>
                                <div class="small text-muted">مطالبة بمصروفات عامة مسجّلة</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-bar row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label">تاريخ المطالبة</label>
                <input type="date" name="claim_date" class="form-control" value="{{ old('claim_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-9">
                <label class="form-label">ملاحظات</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="صيغة اختيارية تُطبع مع المطالبة">
            </div>
        </div>

        <div id="invoicesPane">
            @if ($invoices->isEmpty())
                <div class="alert alert-info">لا توجد فواتير غير مسددة متاحة لمطالبة الفواتير. يمكنك إصدار مطالبة تمويل لإيداع رصيد.</div>
            @else
                <div class="emdad-panel mb-3">
                    <div class="emdad-panel-head">اختيار الفواتير المشمولة في المطالبة</div>
                    <div class="table-responsive">
                        <table class="table table-bordered text-center">
                            <thead class="table-dark">
                                <tr>
                                    <th></th>
                                    <th>الرقم</th>
                                    <th>التاريخ</th>
                                    <th>المشروع</th>
                                    <th>المورد</th>
                                    <th>الإجمالي الأصلي</th>
                                    <th>قيمة الربح</th>
                                    <th>بعد الربح</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input claim-inv" name="invoice_ids[]" value="{{ $invoice->id }}"
                                                   data-cost="{{ $invoice->total_cost }}" data-profit="{{ $invoice->total_profit }}" data-after="{{ $invoice->total_after_profit }}"
                                                   @checked(in_array($invoice->id, old('invoice_ids', [])))>
                                        </td>
                                        <td>{{ $invoice->number }}</td>
                                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                        <td>{{ $invoice->project->name ?? '—' }}</td>
                                        <td>{{ $invoice->supplier->name ?? '—' }}</td>
                                        <td>@money($invoice->total_cost)</td>
                                        <td>@money($invoice->total_profit)</td>
                                        <td>@money($invoice->total_after_profit)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <div class="claim-amount-card">
                            <div class="label">قيمة المطالبة المالية</div>
                            <div class="value" id="cCost">0.000</div>
                            <div>الإجمالي الأصلي لـ <strong id="cCount">0</strong> فاتورة</div>
                        </div>
                    </div>
                    <div class="col-md-3"><div class="p-3 rounded text-center h-100" style="background:#fff8e8;border:1px solid #ead9a6">إجمالي الأرباح<br><strong id="cProfit" class="fs-4">0.000</strong></div></div>
                    <div class="col-md-4"><div class="p-3 rounded text-white text-center h-100" style="background:#1a2029">بعد الربح (للعلم)<br><strong id="cAfter" class="fs-4">0.000</strong></div></div>
                </div>
            @endif
        </div>

        <div id="expensesPane" class="d-none">
            @if ($expenses->isEmpty())
                <div class="alert alert-info">لا توجد مصروفات متاحة للمطالبة. سجّلها أولاً من صفحة المصروفات العامة.</div>
            @else
                <div class="emdad-panel mb-3">
                    <div class="emdad-panel-head">اختيار المصروفات</div>
                    <div class="table-responsive">
                        <table class="table table-bordered text-center">
                            <thead class="table-dark">
                                <tr>
                                    <th></th>
                                    <th>الرقم</th>
                                    <th>التاريخ</th>
                                    <th>البيان</th>
                                    <th>المبلغ</th>
                                    <th>الصرف</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $expense)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input claim-exp" name="expense_ids[]" value="{{ $expense->id }}"
                                                   data-amount="{{ $expense->amount }}" @checked(in_array($expense->id, old('expense_ids', [])))>
                                        </td>
                                        <td>{{ $expense->number }}</td>
                                        <td>{{ $expense->expense_date->format('Y-m-d') }}</td>
                                        <td>{{ $expense->title }}</td>
                                        <td>@money($expense->amount)</td>
                                        <td>{{ $expense->isPaid() ? 'مصروف' : 'غير مصروف' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">إجمالي المصروفات المختارة: <strong id="eCost">0.000</strong></div>
                </div>
            @endif
        </div>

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
            <label class="form-label">صور المطالبة / التحويل البنكي</label>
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
        <button class="btn btn-primary w-100 py-2">إصدار المطالبة</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
function money(n){ return (Math.round(n*1000)/1000).toFixed(3); }
function sumClaims(){
    let c=0,p=0,a=0,n=0;
    document.querySelectorAll('.claim-inv:checked').forEach(function(el){
        c += parseFloat(el.dataset.cost)||0;
        p += parseFloat(el.dataset.profit)||0;
        a += parseFloat(el.dataset.after)||0;
        n++;
    });
    const costEl = document.getElementById('cCost');
    if (!costEl) return;
    costEl.textContent = money(c);
    document.getElementById('cProfit').textContent = money(p);
    document.getElementById('cAfter').textContent = money(a);
    document.getElementById('cCount').textContent = n;
}
function sumExpenses(){
    let t=0;
    document.querySelectorAll('.claim-exp:checked').forEach(function(el){ t += parseFloat(el.dataset.amount)||0; });
    const el = document.getElementById('eCost');
    if (el) el.textContent = money(t);
}
function toggleClaimType(){
    const type = document.querySelector('input[name="type"]:checked')?.value || 'invoices';
    document.getElementById('invoicesPane').classList.toggle('d-none', type !== 'invoices');
    document.getElementById('fundingPane').classList.toggle('d-none', type !== 'funding');
    document.getElementById('expensesPane').classList.toggle('d-none', type !== 'expenses');
    document.getElementById('settleNowLabel').textContent = 'تسجيل الاستلام الآن وإيداع المبلغ الفعلي في الخزينة';
    document.querySelectorAll('.claim-type-card').forEach(function (card) {
        card.classList.toggle('active', card.querySelector('input').checked);
    });
}
document.getElementById('settleNow').addEventListener('change', function () {
    document.getElementById('receivedNowBox').classList.toggle('d-none', !this.checked);
});
document.querySelectorAll('.claim-inv').forEach(el => el.addEventListener('change', sumClaims));
document.querySelectorAll('.claim-exp').forEach(el => el.addEventListener('change', sumExpenses));
document.querySelectorAll('input[name="type"]').forEach(el => el.addEventListener('change', toggleClaimType));
sumClaims();
sumExpenses();
toggleClaimType();
</script>
@endpush
