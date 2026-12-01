@extends('layouts.app')
@section('title', 'ربح الأصناف')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">تقرير نسبة ربح كل صنف</h4>
    </div>
    <form class="row g-2 mb-3 filter-bar" method="GET">
        <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
        <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
        <div class="col-md-2"><button class="btn btn-dark w-100">تصفية</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-bordered table-striped text-center DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الصنف</th>
                    <th>الفئة</th>
                    <th>الكمية</th>
                    <th>الإجمالي الأصلي</th>
                    <th>الربح</th>
                    <th>بعد الربح</th>
                    <th>نسبة الربح</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->category->name ?? '—' }}</td>
                        <td>@money($item->qty_sum)</td>
                        <td>@money($item->cost_sum)</td>
                        <td>@money($item->profit_sum)</td>
                        <td>@money($item->after_sum)</td>
                        <td class="fw-bold">@money($item->profit_percent) %</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
