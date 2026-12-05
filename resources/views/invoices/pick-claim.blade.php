@extends('layouts.app')
@section('title', 'اختيار مطالبة للفاتورة')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0">إضافة فاتورة شراء</h4>
        <div class="small mt-1 opacity-75">اختر المطالبة أولاً ثم أدخل الأصناف بعد استلام البضاعة</div>
    </div>
    @include('partials.alerts')

    @include('reports.partials.stats', ['cards' => [
        ['label' => 'مطالبات بانتظار فاتورة', 'value' => $stats['pending_count'], 'tone' => 'original'],
        ['label' => 'قيمتها', 'value' => \App\Support\Money::format($stats['pending_total']), 'tone' => 'original'],
        ['label' => 'فواتير الفترة', 'value' => $stats['period_count'], 'tone' => 'profit'],
        ['label' => 'أرباح الفترة', 'value' => \App\Support\Money::format($stats['period_profit']), 'tone' => 'after'],
    ]])

    <form class="filter-bar row g-2 mb-3" method="GET">
        <div class="col-md-3">
            <label class="form-label fw-bold">من</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">إلى</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button class="btn btn-dark">تصفية الفترة</button>
        </div>
        <div class="col-12 form-text">الافتراضي من أول الشهر قبل ثلاثة أشهر حتى اليوم. فواتير الفترة: {{ $stats['period_count'] }} — المصروف @money($stats['period_cost']) — بعد الربح @money($stats['period_after'])</div>
    </form>

    @if ($claims->isEmpty())
        <div class="emdad-panel p-4 text-center">
            <p class="mb-3">لا توجد مطالبة مستلمة بدون فاتورة. أصدر المطالبة، أكّد الاستلام، ثم أضف الفاتورة من صفحة المطالبة.</p>
            @can('claims.create')
                <a href="{{ route('claims.create', ['fresh' => 1]) }}" class="btn btn-primary">إصدار مطالبة موردين</a>
            @endcan
        </div>
    @else
        <div class="emdad-panel">
            <div class="emdad-panel-head">مطالبات بانتظار فاتورة الشراء</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>المطالبة</th>
                            <th>التاريخ</th>
                            <th>المشروع</th>
                            <th>الموردون</th>
                            <th>القيمة</th>
                            <th>الحالة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claims as $claim)
                            <tr>
                                <td class="fw-bold"><a href="{{ route('claims.show', $claim) }}">{{ $claim->number }}</a></td>
                                <td>{{ $claim->claim_date->format('Y-m-d') }}</td>
                                <td>{{ $claim->project->name ?? '—' }}</td>
                                <td>{{ $claim->suppliers->pluck('supplier_name')->filter()->unique()->implode('، ') }}</td>
                                <td>@money($claim->total_cost)</td>
                                <td>
                                    @if ($claim->isSettled())
                                        <span class="badge bg-success">مستلمة</span>
                                    @else
                                        <span class="badge bg-info text-dark">صادرة</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="btn btn-primary btn-sm" href="{{ route('invoices.create', ['claim' => $claim->id]) }}">إضافة الفاتورة</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
