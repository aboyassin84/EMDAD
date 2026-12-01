@extends('layouts.app')
@section('title', 'تقرير المشروع')

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-diagram-project me-2"></i> تقرير المشروع</h4>
        <div class="small mt-1 opacity-75">يمكن اختيار مشروع أو أكثر. حدد الفترة ثم اعرض الفواتير والإجماليات.</div>
    </div>
    @if ($selectedProjects->isNotEmpty())
        @include('reports.partials.stats', ['cards' => [
            ['label' => 'إجمالي المشتريات', 'value' => \App\Support\Money::format($projectSummaries->sum('purchases')), 'tone' => 'original', 'col' => 'col-md-3'],
            ['label' => 'إجمالي المصروفات', 'value' => \App\Support\Money::format($totals['expenses']), 'tone' => 'original', 'col' => 'col-md-3'],
            ['label' => 'إجمالي صافي الربح', 'value' => \App\Support\Money::format($totals['profit']), 'tone' => 'profit', 'col' => 'col-md-3'],
            ['label' => 'إجمالي المبلغ بعد الربح', 'value' => \App\Support\Money::format($totals['after']), 'tone' => 'after', 'col' => 'col-md-3'],
        ]])
    @endif

    <form class="report-toolbar js-project-report-form" method="GET">
        <div>
            <label>المشاريع</label>
            <select name="project_ids[]" class="form-select js-tom-select" multiple placeholder="اختر مشروعاً أو أكثر">
                @foreach ($projects as $row)
                    <option value="{{ $row->id }}" @selected($selectedProjects->contains('id', $row->id))>{{ $row->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>من</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div>
            <label>إلى</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="actions">
            @if ($selectedProjects->isNotEmpty())
                <a class="btn btn-warning" target="_blank" href="{{ route('reports.project.print', request()->query()) }}">
                    <i class="fas fa-print"></i> طباعة بالصور
                </a>
            @endif
            <button class="btn btn-dark">عرض التقرير</button>
            @if ($selectedProjects->isNotEmpty())
                <a class="btn btn-outline-dark" target="_blank" href="{{ route('reports.project.print-summary', request()->query()) }}">
                    <i class="fas fa-table"></i> تقرير تفصيلي
                </a>
            @endif
        </div>
    </form>

    @if ($selectedProjects->isEmpty())
        <div class="emdad-panel p-4 text-center">اختر مشروعاً أو أكثر لعرض الإجماليات.</div>
    @else
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">فواتير {{ $selectedProjects->pluck('name')->join('، ') }} ({{ $totals['count'] }})</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>المشروع</th>
                            <th>الفاتورة</th>
                            <th>التاريخ</th>
                            <th>الموردون</th>
                            <th>المطالبة</th>
                            <th>المصروف</th>
                            <th>صافي الربح</th>
                            <th>بعد الربح</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $invoice->project->name ?? '—' }}</td>
                                <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                <td>{{ $invoice->suppliersLabel() }}</td>
                                <td>
                                    @if ($invoice->claim)
                                        <a href="{{ route('claims.show', $invoice->claim) }}">{{ $invoice->claim->number }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>@money($invoice->total_cost)</td>
                                <td>@money($invoice->total_profit)</td>
                                <td>@money($invoice->total_after_profit)</td>
                                <td class="text-nowrap">
                                    @php
                                        $printQuery = array_merge(request()->except('invoice_id'), [
                                            'project_ids' => [$invoice->project_id],
                                            'invoice_id' => $invoice->id,
                                        ]);
                                    @endphp
                                    <a class="btn btn-sm btn-warning" target="_blank" href="{{ route('reports.project.print', $printQuery) }}">
                                        <i class="fas fa-print"></i> بالصور
                                    </a>
                                    <a class="btn btn-sm btn-outline-dark" target="_blank" href="{{ route('reports.project.print-summary', $printQuery) }}">
                                        <i class="fas fa-table"></i> تفصيلي
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($expenseClaims->isNotEmpty())
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">مطالبات المصروفات</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>المطالبة</th>
                                <th>المشروع</th>
                                <th>المصروف</th>
                                <th>الربح</th>
                                <th>بعد الربح</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($expenseClaims as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('claims.show', $row) }}">{{ $row->number }}</a></td>
                                    <td>{{ $row->project->name ?? '—' }}</td>
                                    <td>@money($row->total_cost)</td>
                                    <td>@money($row->total_profit)</td>
                                    <td>@money($row->total_after_profit)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.querySelector('.js-project-report-form')?.addEventListener('submit', function (e) {
        const select = this.querySelector('select[name="project_ids[]"]');
        const values = select?.tomselect ? select.tomselect.getValue() : Array.from(select?.selectedOptions || []).map(o => o.value);
        if (!values || values.length === 0) {
            e.preventDefault();
            if (window.toastr) toastr.error('اختر مشروعاً واحداً على الأقل.');
        }
    });
</script>
@endpush
