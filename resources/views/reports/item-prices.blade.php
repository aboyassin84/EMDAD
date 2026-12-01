@extends('layouts.app')
@section('title', 'سجل أسعار الشراء')

@section('content')
<div class="container-fluid page-pad">
    @include('reports.partials.hub', ['group' => 'items', 'current' => 'prices'])
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-tags me-2"></i> أسعار الشراء</h4>
        <div class="small mt-1 opacity-75">سعر الشراء وتاريخه في كل فاتورة تنزيل</div>
    </div>
    @include('reports.partials.stats', ['cards' => [
        ['label' => 'عدد الحركات', 'value' => $totals['count'], 'tone' => 'original'],
        ['label' => 'إجمالي الكميات', 'value' => \App\Support\Money::format($totals['qty']), 'tone' => 'original'],
        ['label' => 'الإجمالي الأصلي', 'value' => \App\Support\Money::format($totals['cost']), 'tone' => 'original'],
        ['label' => 'إجمالي الأرباح', 'value' => \App\Support\Money::format($totals['profit']), 'tone' => 'profit'],
    ]])

    <form class="filter-bar row g-3 mb-3" method="GET">
        <div class="col-md-3">
            <label class="form-label fw-bold">الصنف</label>
            <select name="item_id" class="form-select">
                <option value="">كل الأصناف</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(request('item_id') == $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">المشروع</label>
            <select name="project_id" class="form-select">
                <option value="">الكل</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">المورد</label>
            <select name="supplier_id" class="form-select">
                <option value="">الكل</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">من</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">إلى</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-dark w-100">عرض</button>
        </div>
        <div class="col-12">
            <a class="btn btn-warning" target="_blank" href="{{ route('reports.item-prices.print') }}?{{ http_build_query(request()->query()) }}">طباعة</a>
        </div>
    </form>

    <div class="emdad-panel">
        <div class="table-responsive">
            <table class="table table-bordered table-striped text-center DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>الصنف</th>
                        <th>التاريخ</th>
                        <th>الفاتورة</th>
                        <th>المورد</th>
                        <th>المشروع</th>
                        <th>الكمية</th>
                        <th>السعر الأصلي</th>
                        <th>نسبة الربح</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">{{ $row->item->name ?? '—' }}</td>
                            <td>{{ optional($row->invoice?->invoice_date)->format('Y-m-d') }}</td>
                            <td>{{ $row->invoice->number ?? '—' }}</td>
                            <td>{{ $row->supplierName() }}</td>
                            <td>{{ $row->invoice->project->name ?? '—' }}</td>
                            <td>@money($row->quantity)</td>
                            <td>@money($row->unit_cost)</td>
                            <td>@money($row->profit_percent) %</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
