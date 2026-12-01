@extends('layouts.app')
@section('title', 'فواتير مختارة')

@section('content')
<div class="container-fluid page-pad">
    @include('reports.partials.hub', ['group' => 'invoices', 'current' => 'selected'])
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-check-double me-2"></i> مقارنة فواتير مختارة</h4>
        <div class="small mt-1 opacity-75">حدّد مجموعة فواتير ثم احسب إجمالي تكلفتها وربحها دفعة واحدة</div>
    </div>
    @if ($selected->isNotEmpty())
        @include('reports.partials.stats', ['cards' => [
            ['label' => 'عدد الفواتير', 'value' => $selected->count(), 'tone' => 'original'],
            ['label' => 'الإجمالي الأصلي', 'value' => \App\Support\Money::format($totals['cost']), 'tone' => 'original'],
            ['label' => 'قيمة الربح', 'value' => \App\Support\Money::format($totals['profit']), 'tone' => 'profit'],
            ['label' => 'بعد الربح', 'value' => \App\Support\Money::format($totals['after']), 'tone' => 'after'],
        ]])
    @endif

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
                                    <td>{{ $invoice->suppliersLabel() }}</td>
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
</div>
@endsection
