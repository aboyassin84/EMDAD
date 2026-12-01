@extends('layouts.app')
@section('title', 'فواتير مختارة')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">اختيار فواتير وعرض نسبة وقيمة ربحها</h4>
    </div>
    <form method="POST" action="{{ route('reports.selected') }}">
        @csrf
        <div class="table-responsive mb-3">
            <table class="table table-bordered text-center DataTable">
                <thead class="table-dark">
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
                            <td>@money($invoice->profit_percent)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button class="btn btn-primary mb-4">احتساب الفواتير المحددة</button>
    </form>

    @if ($selected->isNotEmpty())
        <div class="row g-3">
            <div class="col-md-3"><div class="p-3 bg-light rounded text-center">عدد: <strong>{{ $selected->count() }}</strong></div></div>
            <div class="col-md-3"><div class="p-3 bg-light rounded text-center">الإجمالي الأصلي: <strong>@money($totals['cost'])</strong></div></div>
            <div class="col-md-3"><div class="p-3 rounded text-center" style="background:#fff8e8">ربح: <strong>@money($totals['profit'])</strong></div></div>
            <div class="col-md-3"><div class="p-3 text-white rounded text-center" style="background:#1a2029">
                بعد الربح: <strong>@money($totals['after'])</strong><br>
                النسبة: <strong>@money($totals['percent']) %</strong>
            </div></div>
        </div>
    @endif
</div>
@endsection
