@extends('layouts.app')
@section('title', $claim->number)

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('claims.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">مطالبة {{ $claim->typeLabel() }} {{ $claim->number }}</h4>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('claims.print', $claim) }}" class="btn btn-warning btn-sm" target="_blank">طباعة المطالبة</a>
            @can('تعديل')
                @unless ($claim->isSettled())
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#settleModal">تأكيد الاستلام</button>
                @endunless
            @endcan
        </div>
    </div>
    @include('partials.alerts')

    <div class="claim-hero">
        <div class="claim-hero-amt">
            <div class="label">قيمة المطالبة</div>
            <div class="value">@money($claim->total_cost)</div>
            <div class="hint">المبلغ المطالب به</div>
        </div>
        <div class="claim-hero-grid">
            <div class="claim-stat">
                <div class="k">النوع</div>
                <div class="v">{{ $claim->typeLabel() }}</div>
            </div>
            <div class="claim-stat">
                <div class="k">تاريخ المطالبة</div>
                <div class="v">{{ $claim->claim_date->format('Y-m-d') }}</div>
            </div>
            <div class="claim-stat">
                <div class="k">الحالة</div>
                <div class="v">
                    @if ($claim->isSettled())
                        <span class="badge bg-success fs-6">مستلمة</span>
                    @else
                        <span class="badge bg-info text-dark fs-6">صادرة</span>
                    @endif
                </div>
            </div>
            <div class="claim-stat">
                @if ($claim->isSettled())
                    <div class="k">المبلغ المستلم</div>
                    <div class="v">@money($claim->received_amount ?? $claim->total_cost)</div>
                @elseif ($claim->isInvoices())
                    <div class="k">عدد الفواتير</div>
                    <div class="v">{{ $claim->invoices->count() }}</div>
                @elseif ($claim->isExpenses())
                    <div class="k">عدد المصروفات</div>
                    <div class="v">{{ $claim->expenses->count() }}</div>
                @else
                    <div class="k">الغرض</div>
                    <div class="v">تمويل الخزينة</div>
                @endif
            </div>
        </div>
    </div>

    @if ($claim->isFunding())
        <div class="claim-note">
            <span class="ico"><i class="fas fa-sack-dollar"></i></span>
            <div>
                مطالبة تمويل لإيداع مبلغ في خزينة الشركة. عند الاستلام سجّل المبلغ الفعلي حتى لو اختلف عن المطالب به.
                @if ($claim->treasury_deposit_id)
                    <div class="mt-1">تم الربط بإيداع الخزينة رقم <strong>{{ $claim->deposit->number ?? $claim->treasury_deposit_id }}</strong>.</div>
                @endif
            </div>
        </div>
    @elseif ($claim->isExpenses())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">مصروفات المطالبة</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center">
                    <thead class="table-dark"><tr><th>#</th><th>الرقم</th><th>البيان</th><th>المبلغ</th></tr></thead>
                    <tbody>
                        @foreach ($claim->expenses as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $row->expense->number ?? '—' }}</td>
                                <td>{{ $row->expense->title ?? '—' }}</td>
                                <td>@money($row->frozen_amount)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">فواتير المطالبة</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th><th>الفاتورة</th><th>المشروع</th><th>المورد</th><th>الإجمالي الأصلي</th><th>قيمة الربح</th><th>بعد الربح</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claim->invoices as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><a href="{{ route('invoices.show', $row->invoice) }}">{{ $row->invoice->number ?? '—' }}</a></td>
                                <td>{{ $row->invoice->project->name ?? '—' }}</td>
                                <td>{{ $row->invoice->supplier->name ?? '—' }}</td>
                                <td>@money($row->frozen_total_cost)</td>
                                <td>@money($row->frozen_total_profit)</td>
                                <td>@money($row->frozen_total_after_profit)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="invoice-sum-card original">
                    <div class="label">قيمة المطالبة (الأصلي)</div>
                    <div class="value">@money($claim->total_cost)</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="invoice-sum-card profit">
                    <div class="label">إجمالي أرباح الفواتير</div>
                    <div class="value">@money($claim->total_profit)</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="invoice-sum-card after">
                    <div class="label">بعد الربح (للعلم)</div>
                    <div class="value">@money($claim->total_after_profit)</div>
                </div>
            </div>
        </div>
    @endif

    @if ($claim->notes)
        <div class="claim-note">
            <span class="ico"><i class="fas fa-note-sticky"></i></span>
            <div>{{ $claim->notes }}</div>
        </div>
    @endif

    @if ($claim->attachments->count())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">المرفقات</div>
            <div class="p-3">
                <div class="row g-2">
                    @foreach ($claim->attachments as $attachment)
                        <div class="col-md-2">
                            <a href="{{ route('claims.attachments.download', [$claim, $attachment]) }}" class="d-block border rounded p-2 text-center">
                                @if ($attachment->isImage())
                                    <img src="{{ asset('storage/'.$attachment->file_path) }}" class="img-fluid mb-1" alt="">
                                @endif
                                <div class="small text-truncate">{{ $attachment->original_name }}</div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>

@unless ($claim->isSettled())
<div class="modal fade" id="settleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('claims.settle', $claim) }}" data-confirm-title="تأكيد استلام مبلغ المطالبة">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">المبلغ المستلم فعلياً</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>المبلغ المطالب به: <strong>@money($claim->total_cost)</strong></p>
                    <label class="form-label">المبلغ الذي استلمته</label>
                    <input type="number" step="0.001" min="0.001" name="received_amount" class="form-control form-control-lg" value="{{ $claim->total_cost }}" required>
                    <div class="form-text">يمكن أن يكون أكبر أو أصغر من المطالبة (مثال: طالبت بـ 100 واستلمت 80 أو 120).</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button class="btn btn-success">تأكيد الاستلام وإيداع الخزينة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endunless
@endsection
