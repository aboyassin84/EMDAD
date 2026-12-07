@extends('layouts.app')
@section('title', 'فواتير الشراء')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i> فواتير الشراء</h4>
    </div>
    @include('partials.alerts')
    @include('reports.partials.stats', ['cards' => [
        ['label' => 'عدد الفواتير', 'value' => $invoices->count(), 'tone' => 'original'],
        ['label' => 'الإجمالي الأصلي', 'value' => \App\Support\Money::format($invoices->sum('total_cost')), 'tone' => 'original'],
        ['label' => 'إجمالي الأرباح', 'value' => \App\Support\Money::format($invoices->sum('total_profit')), 'tone' => 'profit'],
        ['label' => 'بعد الربح', 'value' => \App\Support\Money::format($invoices->sum('total_after_profit')), 'tone' => 'after'],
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
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-dark flex-grow-1">تصفية</button>
            @can('إضافة')
            <a href="{{ route('invoices.create') }}" class="btn btn-primary">+</a>
            @endcan
        </div>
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
                    <th>المطالبة</th>
                    <th>الإجمالي الأصلي</th>
                    <th>الربح</th>
                    <th>بعد الربح</th>
                    <th>%</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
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
                        <td>
                            @if ($invoice->claim)
                                @can('claims.view')
                                    <a href="{{ route('claims.show', $invoice->claim) }}">{{ $invoice->claim->number }}</a>
                                @else
                                    {{ $invoice->claim->number }}
                                @endcan
                                @if ($invoice->mismatchesClaim())
                                    <div class="small text-warning fw-bold">غير متطابق</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>@money($invoice->total_cost)</td>
                        <td>@money($invoice->total_profit)</td>
                        <td>@money($invoice->total_after_profit)</td>
                        <td>@money($invoice->profit_percent)</td>
                        <td>
                            @if ($invoice->isPaid())
                                <span class="badge bg-success">مسددة</span>
                            @else
                                <span class="badge bg-warning text-dark">غير مسددة</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-sm btn-info text-white" href="{{ route('invoices.show', $invoice) }}">عرض</a>
                            <a class="btn btn-sm btn-secondary" href="{{ route('invoices.print', $invoice) }}" target="_blank">طباعة</a>
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('invoices.handover', $invoice) }}">محضر تسليم</a>
                            @if ($invoice->hasReturns())
                                <a class="btn btn-sm btn-outline-danger" href="{{ route('invoices.return-handover', $invoice) }}" target="_blank">محضر مرتجع</a>
                            @endif
                            @can('تعديل')
                                @if ($invoice->canAmendItems())
                                    <a class="btn btn-sm btn-warning" href="{{ route('invoices.edit', $invoice) }}"><i class="fas fa-pen"></i> {{ $invoice->mismatchesClaim() ? 'إكمال الأصناف' : 'تعديل' }}</a>
                                @elseif ($invoice->isPaid())
                                    <span class="text-muted small d-block mt-1">مسددة — غير قابلة للتعديل</span>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
