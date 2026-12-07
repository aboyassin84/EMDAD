@extends('layouts.app')
@section('title', 'الرئيسية')

@section('content')
<div class="container-fluid page-pad dashboard-page">
    <div class="dash-welcome mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="dash-logo-wrap">
                    <img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد" class="dash-logo">
                </div>
                <div>
                    <div class="dash-hello">مرحباً، {{ auth()->user()->name }}</div>
                    <div class="dash-sub">{{ config('app.company_name') }} — {{ config('app.company_tagline') }}</div>
                </div>
            </div>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <button type="button" class="stat-chip period-chip" data-bs-toggle="modal" data-bs-target="#periodModal">
                    <i class="fas fa-calendar-days me-1"></i> {{ $from }} → {{ $to }}
                </button>
                <a class="stat-chip" href="{{ route('dashboard.print') }}?from={{ $from }}&to={{ $to }}" target="_blank">
                    <i class="fas fa-print me-1"></i> طباعة اللوحة
                </a>
            </div>
        </div>
    </div>
    @include('partials.alerts')

    @can('claims.view')
    @if (($followUps ?? collect())->isNotEmpty())
        <div class="dash-tasks">
            <div class="dash-tasks-head">
                <span><i class="fas fa-list-check me-1"></i> يحتاج إجراء ({{ $followUps->count() }} مطالبة)</span>
                <a href="{{ route('claims.documents.index') }}" class="text-warning text-decoration-none small">رفع المستندات</a>
            </div>
            @foreach ($followUps as $row)
                <div class="dash-task">
                    <div>
                        <a href="{{ route('claims.show', $row->claim) }}" class="fw-bold">{{ $row->claim->number }}</a>
                        @if ($row->claim->project) — {{ $row->claim->project->name }} @endif
                        — @money($row->claim->total_cost)
                        <div class="issues">{{ implode('، ', $row->issues) }}</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('claims.documents', $row->claim) }}">المستندات</a>
                        @can('purchase_invoices.create')
                            @if ($row->claim->isSuppliers() && $row->claim->isSettled() && ! $row->claim->purchaseInvoice)
                                <a class="btn btn-sm btn-primary" href="{{ route('invoices.create', ['claim' => $row->claim->id]) }}">فاتورة</a>
                            @elseif ($row->claim->purchaseInvoice?->hasPendingHandover())
                                <a class="btn btn-sm btn-primary" href="{{ route('invoices.handover', $row->claim->purchaseInvoice) }}">محضر المتبقّي</a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @endcan

    @can('purchase_invoices.view')
    @if (($pendingHandovers ?? collect())->isNotEmpty())
        <div class="dash-tasks mb-3">
            <div class="dash-tasks-head">
                <span><i class="fas fa-truck-ramp-box me-1"></i> استلام متبقّي ({{ $pendingHandovers->count() }} فاتورة)</span>
                <a href="{{ route('invoices.handovers.pending') }}" class="text-warning text-decoration-none small">كل المتبقّي</a>
            </div>
            @foreach ($pendingHandovers->take(8) as $invoice)
                @php $left = $invoice->pendingHandoverItems(); @endphp
                <div class="dash-task">
                    <div>
                        <a href="{{ route('invoices.show', $invoice) }}" class="fw-bold">{{ $invoice->number }}</a>
                        @if ($invoice->claim) — {{ $invoice->claim->number }} @endif
                        @if ($invoice->project) — {{ $invoice->project->name }} @endif
                        <div class="issues">متبقّي {{ $left->count() }} صنف: {{ $left->map->supplierName()->unique()->implode('، ') }}</div>
                    </div>
                    <a class="btn btn-sm btn-primary" href="{{ route('invoices.handover', $invoice) }}">محضر المتبقّي</a>
                </div>
            @endforeach
        </div>
    @endif
    @endcan

    <div class="row g-3 mb-4">
        @can('treasury.view')
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-navy h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-wallet me-1"></i> رصيد الخزينة</div>
                    <div class="kpi-value">@money($treasuryBalance)</div>
                    <div class="kpi-sub">الإيداعات @money($depositsTotal)</div>
                </div>
            </div>
        </div>
        @endcan
        @can('purchase_invoices.view')
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-olive h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-check-double me-1"></i> إجمالي المسدد</div>
                    <div class="kpi-value">@money($paidTotal)</div>
                    <div class="kpi-sub">{{ $paidCount }} فاتورة مسددة بالقيمة الأصلية</div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-gold h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-file-invoice-dollar me-1"></i> المطالبات المستقبلية</div>
                    <div class="kpi-value">@money($openTotal)</div>
                    <div class="kpi-sub">{{ $openCount }} فاتورة غير مسددة — أرباحها @money($openProfit)</div>
                </div>
            </div>
        </div>
        @endcan
        @can('claims.view')
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-slate h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-file-signature me-1"></i> مطالبات صادرة</div>
                    <div class="kpi-value">@money($issuedClaimsTotal)</div>
                    <div class="kpi-sub">{{ $issuedClaimsCount }} مطالبة بانتظار السداد</div>
                </div>
            </div>
        </div>
        @endcan
        @can('purchase_invoices.view')
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-cream h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-chart-line me-1"></i> أرباح الفترة</div>
                    <div class="kpi-value">@money($periodProfit)</div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card kpi-card kpi-navy h-100">
                <div class="card-body">
                    <div class="kpi-label"><i class="fas fa-file-invoice me-1"></i> إجمالي الفواتير</div>
                    <div class="kpi-value">{{ $invoicesCount }}</div>
                    <div class="kpi-sub">{{ $periodCount }} فاتورة خلال الفترة</div>
                </div>
            </div>
        </div>
        @endcan
    </div>

    <div class="row g-3">
        @can('purchase_invoices.view')
        <div class="col-lg-7">
            <div class="emdad-panel h-100">
                <div class="emdad-panel-head"><i class="fas fa-clock-rotate-left me-1"></i> آخر الفواتير</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center emdad-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الرقم</th>
                                <th>التاريخ</th>
                                <th>المشروع</th>
                                <th>المورد</th>
                                <th>الإجمالي الأصلي</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentInvoices as $invoice)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a>
                                        @can('purchase_invoices.update')
                                            @unless ($invoice->isPaid())
                                                <a class="btn btn-sm btn-warning py-0 ms-1" href="{{ route('invoices.edit', $invoice) }}">تعديل</a>
                                            @endunless
                                        @endcan
                                    </td>
                                    <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                    <td>{{ $invoice->project->name ?? '—' }}</td>
                                    <td>{{ $invoice->suppliersLabel() }}</td>
                                    <td>@money($invoice->total_cost)</td>
                                    <td>
                                        @if ($invoice->isPaid())
                                            <span class="badge bg-success">مسددة</span>
                                        @else
                                            <span class="badge bg-warning text-dark">غير مسددة</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7">لا توجد فواتير</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endcan
        <div class="col-lg-5">
            @can('purchase_invoices.view')
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head"><i class="fas fa-hourglass-half me-1"></i> مطالبات مستقبلية</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center emdad-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الفاتورة</th>
                                <th>المورد</th>
                                <th>الإجمالي الأصلي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($futureClaims as $invoice)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                    <td>{{ $invoice->suppliersLabel() }}</td>
                                    <td>@money($invoice->total_cost)</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">لا توجد فواتير غير مسددة</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endcan
            @can('treasury.view')
            <div class="emdad-panel">
                <div class="emdad-panel-head"><i class="fas fa-arrow-down me-1"></i> آخر الإيداعات</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center emdad-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الرقم</th>
                                <th>التاريخ</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentDeposits as $deposit)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $deposit->number }}</td>
                                    <td>{{ $deposit->deposit_date->format('Y-m-d') }}</td>
                                    <td>@money($deposit->amount)</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">لا توجد إيداعات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endcan
        </div>
    </div>
</div>

<div class="modal fade" id="periodModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="GET" action="{{ route('dashboard') }}" data-no-confirm>
                <div class="modal-header">
                    <h5 class="modal-title">تحديد مدة العرض</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">اختر فترة أرباح الفواتير والإحصاءات الزمنية في اللوحة.</p>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">من تاريخ</label>
                            <input type="date" name="from" id="dashFrom" class="form-control" value="{{ $from }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">إلى تاريخ</label>
                            <input type="date" name="to" id="dashTo" class="form-control" value="{{ $to }}" required>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-dark period-preset" data-from="{{ now()->startOfMonth()->toDateString() }}" data-to="{{ now()->toDateString() }}">هذا الشهر</button>
                        <button type="button" class="btn btn-sm btn-outline-dark period-preset" data-from="{{ now()->subMonthNoOverflow()->startOfMonth()->toDateString() }}" data-to="{{ now()->subMonthNoOverflow()->endOfMonth()->toDateString() }}">الشهر السابق</button>
                        <button type="button" class="btn btn-sm btn-outline-dark period-preset" data-from="{{ now()->subDays(29)->toDateString() }}" data-to="{{ now()->toDateString() }}">آخر 30 يوماً</button>
                        <button type="button" class="btn btn-sm btn-outline-dark period-preset" data-from="{{ now()->startOfYear()->toDateString() }}" data-to="{{ now()->toDateString() }}">منذ بداية السنة</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button class="btn btn-primary">تطبيق الفترة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.period-preset').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('dashFrom').value = this.dataset.from;
        document.getElementById('dashTo').value = this.dataset.to;
    });
});
</script>
@endpush
