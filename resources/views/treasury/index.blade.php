@extends('layouts.app')
@section('title', 'الخزينة')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
            <h4 class="mb-0"><i class="fas fa-wallet me-2"></i> الخزينة</h4>
    </div>
    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card kpi-card kpi-navy h-100">
                <div class="card-body text-center">
                    <div class="kpi-label">المتبقي في الخزينة</div>
                    <div class="kpi-value text-warning">@money($balance)</div>
                    <div class="kpi-sub">تمويل وإيداع مباشر − المصروف من الخزينة</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card kpi-olive h-100">
                <div class="card-body text-center">
                    <div class="kpi-label">إيداعات الخزينة</div>
                    <div class="kpi-value">@money($depositsTotal)</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card kpi-wine h-100">
                <div class="card-body text-center">
                    <div class="kpi-label">المصروف من الخزينة</div>
                    <div class="kpi-value">@money($paidTotal)</div>
                    <div class="kpi-sub">فواتير @money($paidInvoicesTotal) + مصروفات @money($paidExpensesTotal)</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-pills emdad-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-deposit-btn" data-bs-toggle="pill" data-bs-target="#tab-deposit" type="button">إيداع مبلغ</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-history-btn" data-bs-toggle="pill" data-bs-target="#tab-history" type="button">حركة الإيداعات</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-movements-btn" data-bs-toggle="pill" data-bs-target="#tab-movements" type="button">حركة الخزينة</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-deposit">
            @can('إضافة')
            <div class="emdad-panel">
                <div class="emdad-panel-head">إيداع مبلغ في الخزينة</div>
                <div class="p-4">
                    <form method="POST" action="{{ route('treasury.store') }}" enctype="multipart/form-data" data-confirm-title="تأكيد تسجيل الإيداع">
                        @csrf
                        <div class="row g-4">
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">المبلغ</label>
                                <input type="number" step="0.001" min="0.001" name="amount" class="form-control form-control-lg" required>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">التاريخ</label>
                                <input type="date" name="deposit_date" class="form-control form-control-lg" value="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">صورة الإيداع</label>
                                <input type="file" name="attachments[]" class="form-control form-control-lg" multiple accept="image/*,.pdf">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">الوصف</label>
                                <input type="text" name="description" class="form-control form-control-lg" required placeholder="مثال: استلام دفعة من الإدارة">
                            </div>
                            <div class="col-12 d-flex flex-wrap gap-2">
                                <button class="btn btn-primary btn-lg px-4">تسجيل الإيداع</button>
                                <a href="{{ route('claims.create', ['fresh' => 1]) }}" class="btn btn-outline-dark btn-lg">مطالبة تمويل أو سداد فواتير</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @else
                <div class="alert alert-info">لا تملك صلاحية تسجيل إيداع.</div>
            @endcan
        </div>

        <div class="tab-pane fade" id="tab-history">
            <div class="emdad-panel">
                <div class="emdad-panel-head">حركة الإيداعات</div>
                <div class="p-3">
                    <table class="table table-bordered table-striped text-center DataTable">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>الرقم</th>
                                <th>التاريخ</th>
                                <th>المبلغ</th>
                                <th>المشروع</th>
                                <th>المطالبة</th>
                                <th>الوصف</th>
                                <th>بواسطة</th>
                                <th>المرفق</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deposits as $deposit)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $deposit->number }}</td>
                                    <td>{{ $deposit->deposit_date->format('Y-m-d') }}</td>
                                    <td>@money($deposit->amount)</td>
                                    <td>{{ $deposit->claim?->project?->name ?? '—' }}</td>
                                    <td>{{ $deposit->claim->number ?? '—' }}</td>
                                    <td>{{ $deposit->description }}</td>
                                    <td>{{ $deposit->creator->name ?? '—' }}</td>
                                    <td>
                                        @if ($deposit->attachments->isNotEmpty())
                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#depAtt{{ $deposit->id }}">
                                                <i class="fas fa-image"></i> عرض الصورة
                                            </button>
                                        @else
                                            <span class="text-muted">لا يوجد</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-movements">
            <div class="emdad-panel">
                <div class="emdad-panel-head d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>حركة الخزينة — الصادر والوارد</span>
                    <a class="btn btn-sm btn-warning" target="_blank" href="{{ route('treasury.movements.print', ['from' => $from, 'to' => $to]) }}">
                        <i class="fas fa-print"></i> طباعة الحركة
                    </a>
                </div>
                <div class="p-3">
                    <form method="GET" action="{{ route('treasury.index') }}" class="row g-2 align-items-end mb-3" data-no-confirm>
                        <input type="hidden" name="tab" value="movements">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">من تاريخ</label>
                            <input type="date" name="from" class="form-control" value="{{ $from }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">إلى تاريخ</label>
                            <input type="date" name="to" class="form-control" value="{{ $to }}" required>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary">عرض الفترة</button>
                        </div>
                    </form>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4"><div class="kpi-mini">رصيد أول المدة <strong>@money($opening)</strong></div></div>
                        <div class="col-md-4"><div class="kpi-mini in">إجمالي الوارد <strong>@money($inTotal)</strong></div></div>
                        <div class="col-md-4"><div class="kpi-mini out">إجمالي الصادر <strong>@money($outTotal)</strong></div></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped text-center ledger-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>التاريخ</th>
                                    <th>النوع</th>
                                    <th>المصدر</th>
                                    <th>الرقم</th>
                                    <th>المشروع</th>
                                    <th>البيان</th>
                                    <th>وارد</th>
                                    <th>صادر</th>
                                    <th>الرصيد</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>—</td>
                                    <td>{{ $from }}</td>
                                    <td><span class="badge bg-secondary">افتتاح</span></td>
                                    <td>رصيد</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>رصيد أول المدة</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>@money($opening)</td>
                                </tr>
                                @foreach ($movements as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $row->date->format('Y-m-d') }}</td>
                                        <td>
                                            @if ($row->direction === 'both')
                                                <span class="badge bg-primary">وارد / صادر</span>
                                            @elseif ($row->direction === 'in')
                                                <span class="badge bg-success">وارد</span>
                                            @else
                                                <span class="badge bg-danger">صادر</span>
                                            @endif
                                        </td>
                                        <td>{{ $row->source }}</td>
                                        <td>{{ $row->number }}</td>
                                        <td>{{ $row->project ?? '—' }}</td>
                                        <td class="text-start">{{ $row->description }}</td>
                                        <td>{{ $row->in > 0 ? \App\Support\Money::format($row->in) : '—' }}</td>
                                        <td>{{ $row->out > 0 ? \App\Support\Money::format($row->out) : '—' }}</td>
                                        <td>@money($row->balance)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="7">الإجمالي / رصيد آخر المدة</td>
                                    <td>@money($inTotal)</td>
                                    <td>@money($outTotal)</td>
                                    <td>@money($closing)</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@foreach ($deposits as $deposit)
    @if ($deposit->attachments->isNotEmpty())
        <div class="modal fade" id="depAtt{{ $deposit->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">مرفق الإيداع {{ $deposit->number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center deposit-preview">
                        @foreach ($deposit->attachments as $attachment)
                            @if ($attachment->isImage())
                                <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="{{ $attachment->original_name }}" class="mb-3">
                            @else
                                <a class="btn btn-outline-dark mb-2" href="{{ route('treasury.attachments.download', [$deposit, $attachment]) }}">
                                    <i class="fas fa-file"></i> {{ $attachment->original_name }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endsection

@push('scripts')
<script>
(function () {
    const tab = new URLSearchParams(window.location.search).get('tab');
    const historyBtn = document.getElementById('tab-history-btn');
    const movementsBtn = document.getElementById('tab-movements-btn');
    if (tab === 'history' && historyBtn) new bootstrap.Tab(historyBtn).show();
    if (tab === 'movements' && movementsBtn) new bootstrap.Tab(movementsBtn).show();
    [historyBtn, movementsBtn].forEach(function (btn) {
        if (!btn) return;
        btn.addEventListener('shown.bs.tab', function () {
            if (window.jQuery && jQuery.fn.DataTable) {
                const pane = document.querySelector(btn.dataset.bsTarget);
                if (pane) jQuery(pane).find('.DataTable').DataTable().columns.adjust();
            }
        });
    });
})();
</script>
@endpush
