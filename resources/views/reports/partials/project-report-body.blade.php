@php
    $print = $print ?? false;
    $title = $title ?? ('تقرير '.$selectedProjects->pluck('name')->join(' — '));
    $expenseProjects = $projectSummaries->filter(fn ($row) => $row->claims_count > 0)->values();
@endphp

<div class="head">
    <div class="brand">
        <div class="en">EMDAD</div>
        <h1>{{ config('app.company_name') }}</h1>
        <div class="tag">{{ config('app.company_tagline') }}</div>
    </div>
    <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
</div>
<div class="seal">{{ $title }}</div>
<p class="empty">الفترة من {{ $from }} إلى {{ $to }} — تاريخ الطباعة {{ now()->format('Y-m-d') }}</p>
<div class="sums">
    <div class="sum orig">
        <div class="k">إجمالي المشتريات</div>
        <div class="v">@money($projectSummaries->sum('purchases'))</div>
    </div>
    <div class="sum orig">
        <div class="k">إجمالي المصروفات</div>
        <div class="v">@money($totals['expenses'])</div>
    </div>
    <div class="sum prof">
        <div class="k">إجمالي صافي الربح</div>
        <div class="v">@money($totals['profit'])</div>
    </div>
    <div class="sum after">
        <div class="k">إجمالي المبلغ بعد الربح</div>
        <div class="v">@money($totals['after'])</div>
    </div>
</div>

<div class="kicker">المشاريع</div>
<table class="lines">
    <thead>
        <tr>
            <th>#</th>
            <th>المشروع</th>
            <th>إجمالي المشتريات</th>
            <th>إجمالي الأرباح</th>
            <th>السعر بعد الربح</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($projectSummaries as $row)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $row->project->name }}</td>
                <td>@money($row->purchases)</td>
                <td class="profit">@money($row->invoice_profit)</td>
                <td>@money($row->invoice_after)</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="2"><strong>الإجمالي</strong></td>
            <td><strong>@money($projectSummaries->sum('purchases'))</strong></td>
            <td class="profit"><strong>@money($projectSummaries->sum('invoice_profit'))</strong></td>
            <td><strong>@money($projectSummaries->sum('invoice_after'))</strong></td>
        </tr>
    </tbody>
</table>

@if ($expenseProjects->isNotEmpty())
    <div class="kicker">مطالبات المصروفات</div>
    <table class="lines">
        <thead>
            <tr>
                <th>#</th>
                <th>المشروع</th>
                <th>إجمالي المطالبات</th>
                <th>إجمالي المصروفات</th>
                <th>السعر الأصلي</th>
                <th>الأرباح</th>
                <th>بعد الربح</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($expenseProjects as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->project->name }}</td>
                    <td>{{ $row->claims_count }}</td>
                    <td>@money($row->expenses)</td>
                    <td>@money($row->expenses)</td>
                    <td class="profit">@money($row->expense_profit)</td>
                    <td>@money($row->expense_after)</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2"><strong>الإجمالي</strong></td>
                <td><strong>{{ $expenseProjects->sum('claims_count') }}</strong></td>
                <td><strong>@money($expenseProjects->sum('expenses'))</strong></td>
                <td><strong>@money($expenseProjects->sum('expenses'))</strong></td>
                <td class="profit"><strong>@money($expenseProjects->sum('expense_profit'))</strong></td>
                <td><strong>@money($expenseProjects->sum('expense_after'))</strong></td>
            </tr>
        </tbody>
    </table>
@endif

@if (! ($print && $multiProject))
    <div class="kicker">فواتير الشراء</div>
    <table class="lines">
        <thead>
            <tr>
                <th>#</th>
                <th>الفاتورة</th>
                <th>التاريخ</th>
                <th>الموردون</th>
                <th>المطالبة</th>
                <th>المصروف</th>
                <th>صافي الربح</th>
                <th>بعد الربح</th>
                @if (! $print)
                    <th></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        @if ($print)
                            {{ $invoice->number }}
                        @else
                            <a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a>
                        @endif
                    </td>
                    <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                    <td>{{ $invoice->suppliersLabel() }}</td>
                    <td>
                        @if ($invoice->claim && ! $print)
                            <a href="{{ route('claims.show', $invoice->claim) }}">{{ $invoice->claim->number }}</a>
                        @else
                            {{ $invoice->claim->number ?? '—' }}
                        @endif
                    </td>
                    <td>@money($invoice->total_cost)</td>
                    <td class="profit">@money($invoice->total_profit)</td>
                    <td>@money($invoice->total_after_profit)</td>
                    @if (! $print)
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
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $print ? 8 : 9 }}">لا توجد فواتير في الفترة المحددة.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif
