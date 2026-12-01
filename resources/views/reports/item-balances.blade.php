@extends('layouts.app')
@section('title', 'أرصدة الأصناف')

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-boxes-stacked me-2"></i> تقرير أرصدة الأصناف</h4>
        <div class="small mt-1 opacity-75">حسب المشروع — إجمالي الأعداد والقيم الأصلية وبعد الربح</div>
    </div>

    <form class="filter-bar row g-3 mb-3" method="GET">
        <div class="col-lg-5">
            <label class="form-label fw-bold">المشاريع</label>
            <select name="project_ids[]" class="form-select" multiple>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected(in_array((string) $project->id, array_map('strval', $projectIds), true))>{{ $project->name }}</option>
                @endforeach
            </select>
            <div class="form-text">اختر مشروعاً أو أكثر. إن لم تحدد يظهر كل المشاريع.</div>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">من</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">إلى</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="col-md-3 d-flex align-items-end gap-2">
            <button class="btn btn-dark flex-grow-1">عرض الأرصدة</button>
            <a class="btn btn-warning" target="_blank" href="{{ route('reports.item-balances.print') }}?{{ http_build_query(request()->query()) }}">
                <i class="fas fa-print"></i>
            </a>
        </div>
    </form>

    @if ($selectedProjects->isNotEmpty())
        <div class="mb-3 d-flex flex-wrap gap-2">
            @foreach ($selectedProjects as $project)
                <span class="badge rounded-pill" style="background:#1a2140;color:#f0d39a">{{ $project->name }}</span>
            @endforeach
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="claim-amount-card h-100"><div class="label">إجمالي الأعداد</div><div class="value fs-3">@money($totals['qty'])</div></div></div>
        <div class="col-md-3"><div class="p-3 rounded h-100 text-center" style="background:#fffdf6;border:1px solid #ead9a6"><div class="small text-muted">الإجمالي الأصلي</div><div class="fs-4 fw-bold">@money($totals['cost'])</div></div></div>
        <div class="col-md-3"><div class="p-3 rounded h-100 text-center" style="background:#fff8e8;border:1px solid #d4a856"><div class="small text-muted">إجمالي الربح</div><div class="fs-4 fw-bold">@money($totals['profit'])</div></div></div>
        <div class="col-md-3"><div class="p-3 rounded h-100 text-center text-white" style="background:#1a2140"><div class="small">بعد الأرباح</div><div class="fs-4 fw-bold">@money($totals['after'])</div></div></div>
    </div>

    <div class="emdad-panel">
        <div class="table-responsive">
            <table class="table table-bordered table-striped text-center DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>الصنف</th>
                        <th>الفئة</th>
                        <th>إجمالي الأعداد</th>
                        <th>السعر الأصلي</th>
                        <th>الإجمالي الأصلي</th>
                        <th>إجمالي الربح</th>
                        <th>السعر بعد الأرباح</th>
                        <th>الإجمالي بعد الربح</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">{{ $row->item->name ?? '—' }}</td>
                            <td>{{ $row->item->category->name ?? '—' }}</td>
                            <td>@money($row->qty_sum)</td>
                            <td>@money($row->avg_cost)</td>
                            <td>@money($row->cost_sum)</td>
                            <td>@money($row->profit_sum)</td>
                            <td>@money($row->avg_after)</td>
                            <td>@money($row->after_sum)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
