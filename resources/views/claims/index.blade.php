@extends('layouts.app')
@section('title', 'المطالبات المالية')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-file-signature me-2"></i> المطالبات المالية</h4>
        <div class="small mt-1 opacity-75">مطالبة فواتير للسداد أو مطالبة تمويل لإيداع رصيد في الخزينة</div>
    </div>
    @include('partials.alerts')
    @can('إضافة')
    <a href="{{ route('claims.create') }}" class="btn btn-primary mb-3 w-100">إصدار مطالبة جديدة</a>
    @endcan
    <div class="emdad-panel">
        <div class="table-responsive">
            <table class="table table-bordered table-striped text-center DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>الرقم</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>عدد الفواتير</th>
                        <th>قيمة المطالبة</th>
                        <th>إجمالي الأرباح</th>
                        <th>بعد الربح</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($claims as $claim)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><a href="{{ route('claims.show', $claim) }}">{{ $claim->number }}</a></td>
                            <td>
                                <span class="badge {{ $claim->isFunding() ? 'bg-warning text-dark' : ($claim->isExpenses() ? 'bg-secondary' : 'bg-dark') }}">{{ $claim->typeLabel() }}</span>
                            </td>
                            <td>{{ $claim->claim_date->format('Y-m-d') }}</td>
                            <td>{{ $claim->isInvoices() ? $claim->invoices_count : '—' }}</td>
                            <td class="fw-bold">@money($claim->total_cost)</td>
                            <td>{{ $claim->isInvoices() ? \App\Support\Money::format($claim->total_profit) : '—' }}</td>
                            <td>{{ $claim->isInvoices() ? \App\Support\Money::format($claim->total_after_profit) : '—' }}</td>
                            <td>
                                @if ($claim->isSettled())
                                    <span class="badge bg-success">مستلمة</span>
                                @else
                                    <span class="badge bg-info text-dark">صادرة</span>
                                @endif
                            </td>
                            <td>
                                <a class="btn btn-sm btn-info text-white" href="{{ route('claims.show', $claim) }}">عرض</a>
                                <a class="btn btn-sm btn-warning" href="{{ route('claims.print', $claim) }}" target="_blank">طباعة</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
