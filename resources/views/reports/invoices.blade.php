@extends('layouts.app')
@section('title', 'كشف الفواتير')

@section('content')
<div class="container-fluid p-3">
    @include('reports.partials.hub', ['group' => 'invoices', 'current' => 'ledger'])
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">كشف الفواتير</h4>
    </div>
    @include('reports.partials.stats', ['cards' => [
        ['label' => 'عدد الفواتير', 'value' => $totals['count'], 'tone' => 'original'],
        ['label' => 'الإجمالي الأصلي', 'value' => \App\Support\Money::format($totals['cost']), 'tone' => 'original'],
        ['label' => 'إجمالي الأرباح', 'value' => \App\Support\Money::format($totals['profit']), 'tone' => 'profit'],
        ['label' => 'بعد الربح', 'value' => \App\Support\Money::format($totals['after']), 'tone' => 'after'],
    ]])
    <form class="row g-2 mb-3 filter-bar" method="GET">
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">كل الحالات</option>
                <option value="unpaid" @selected(request('status')==='unpaid')>غير مسددة</option>
                <option value="paid" @selected(request('status')==='paid')>مسددة</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="project_id" class="form-select">
                <option value="">كل المشاريع</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected(request('project_id')==$project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="supplier_id" class="form-select">
                <option value="">كل الموردين</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(request('supplier_id')==$supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
        <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
        <div class="col-md-2"><button class="btn btn-dark w-100">تصفية</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-bordered table-striped text-center DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الرقم</th>
                    <th>التاريخ</th>
                    <th>المشروع</th>
                    <th>المورد</th>
                    <th>الإجمالي الأصلي</th>
                    <th>الربح</th>
                    <th>بعد الربح</th>
                    <th>%</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                        <td>{{ $invoice->project->name ?? '—' }}</td>
                        <td>{{ $invoice->suppliersLabel() }}</td>
                        <td>@money($invoice->total_cost)</td>
                        <td>@money($invoice->total_profit)</td>
                        <td>@money($invoice->total_after_profit)</td>
                        <td>@money($invoice->profit_percent)</td>
                        <td>{{ $invoice->isPaid() ? 'مسددة' : 'غير مسددة' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
