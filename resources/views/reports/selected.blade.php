@extends('layouts.app')
@section('title', 'فواتير مختارة')

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-check-double me-2"></i> اختيار فواتير وعرض نسبة وقيمة ربحها</h4>
        <div class="small mt-1 opacity-75">حدّد مجموعة فواتير ثم احسب إجمالي تكلفتها وربحها دفعة واحدة</div>
    </div>

    <div class="claim-note mb-3">
        <span class="ico"><i class="fas fa-circle-info"></i></span>
        <div>
            هذه الشاشة ليست مطالبة مالية، بل <strong>تقرير مقارنة</strong>.
            تختار فواتير محددة (مثلاً فواتير مشروع أو مورد أو فترة) ثم يظهر مجموع التكلفة الأصلية، مجموع الربح، والإجمالي بعد الربح، ومتوسط نسبة الربح لهذه المجموعة فقط.
            فائدتها: معرفة ربحية صفقة أو مشروع قبل إصدار مطالبة، أو مقارنة مجموعة فواتير دون خلطها مع باقي الفواتير.
        </div>
    </div>

    <form method="POST" action="{{ route('reports.selected') }}">
        @csrf
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">قائمة الفواتير</div>
            <div class="p-3">
                <div class="table-responsive mb-3">
                    <table class="table table-bordered text-center DataTable emdad-table">
                        <thead>
                            <tr>
                                <th></th>
                                <th>الرقم</th>
                                <th>التاريخ</th>
                                <th>المشروع</th>
                                <th>المورد</th>
                                <th>الإجمالي الأصلي</th>
                                <th>الربح</th>
                                <th>بعد الربح</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($all as $invoice)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="form-check-input" name="invoice_ids[]" value="{{ $invoice->id }}"
                                               @checked(in_array($invoice->id, $selectedIds))>
                                    </td>
                                    <td>{{ $invoice->number }}</td>
                                    <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                    <td>{{ $invoice->project->name ?? '—' }}</td>
                                    <td>{{ $invoice->supplier->name ?? '—' }}</td>
                                    <td>@money($invoice->total_cost)</td>
                                    <td>@money($invoice->total_profit)</td>
                                    <td>@money($invoice->total_after_profit)</td>
                                    <td>{{ \App\Support\Money::format($invoice->profit_percent) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button class="btn btn-primary">احتساب الفواتير المحددة</button>
            </div>
        </div>
    </form>

    @if ($selected->isNotEmpty())
        <div class="row g-3">
            <div class="col-md-3">
                <div class="invoice-sum-card original">
                    <div class="label">عدد الفواتير</div>
                    <div class="value">{{ $selected->count() }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="invoice-sum-card original">
                    <div class="label">الإجمالي الأصلي</div>
                    <div class="value">@money($totals['cost'])</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="invoice-sum-card profit">
                    <div class="label">قيمة الربح</div>
                    <div class="value">@money($totals['profit'])</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="invoice-sum-card after">
                    <div class="label">بعد الربح — النسبة {{ \App\Support\Money::format($totals['percent']) }}%</div>
                    <div class="value">@money($totals['after'])</div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
