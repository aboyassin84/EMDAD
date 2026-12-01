@extends('layouts.app')
@section('title', $invoice->number)

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">فاتورة {{ $invoice->number }}</h4>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-warning btn-sm">طباعة</a>
            @can('تعديل')
                @if ($invoice->isPaid())
                    <span class="badge bg-secondary">مسددة — غير قابلة للتعديل</span>
                @else
                    <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-warning btn-sm"><i class="fas fa-pen"></i> تعديل الفاتورة</a>
                @endif
            @endcan
        </div>
    </div>
    @include('partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="emdad-panel h-100">
                <div class="p-3">
                    <div class="small text-muted">التاريخ</div>
                    <strong class="fs-5">{{ $invoice->invoice_date->format('Y-m-d') }}</strong>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="emdad-panel h-100">
                <div class="p-3">
                    <div class="small text-muted">المشروع</div>
                    <strong class="fs-5">{{ $invoice->project->name }}</strong>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="emdad-panel h-100">
                <div class="p-3">
                    <div class="small text-muted">المورد</div>
                    <strong class="fs-5">{{ $invoice->supplier->name }}</strong>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="emdad-panel h-100">
                <div class="p-3">
                    <div class="small text-muted">الحالة</div>
                    @if ($invoice->isPaid()) <span class="badge bg-success fs-6">مسددة</span>
                    @else <span class="badge bg-warning text-dark fs-6">غير مسددة</span> @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="invoice-sum-card original">
                <div class="label">الإجمالي الأصلي</div>
                <div class="value">@money($invoice->total_cost)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="invoice-sum-card profit">
                <div class="label">قيمة الربح ({{ number_format((float) $invoice->profit_percent, 3) }}%)</div>
                <div class="value">@money($invoice->total_profit)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="invoice-sum-card after">
                <div class="label">الإجمالي بعد الأرباح</div>
                <div class="value">@money($invoice->total_after_profit)</div>
            </div>
        </div>
    </div>

    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head">أصناف الفاتورة</div>
        <div class="table-responsive">
            <table class="table table-bordered text-center DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th><th>الصنف</th><th>الكمية</th><th>السعر الأصلي</th><th>نسبة الربح</th><th>بعد الربح</th><th>الإجمالي الأصلي</th><th>إجمالي بعد الربح</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $line)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">{{ $line->item->name ?? '—' }}</td>
                            <td>@money($line->quantity)</td>
                            <td>@money($line->unit_cost)</td>
                            <td>@money($line->profit_percent) %</td>
                            <td>@money($line->unit_after_profit)</td>
                            <td>@money($line->line_cost)</td>
                            <td>@money($line->line_after_profit)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($invoice->notes)
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">ملاحظات</div>
            <div class="p-3">{{ $invoice->notes }}</div>
        </div>
    @endif

    @if ($invoice->attachments->count())
        <div class="emdad-panel">
            <div class="emdad-panel-head">المرفقات</div>
            <div class="p-3">
                <div class="row g-2">
                    @foreach ($invoice->attachments as $attachment)
                        <div class="col-md-2">
                            <a href="{{ route('invoices.attachments.download', [$invoice, $attachment]) }}" class="d-block border rounded p-2 text-center">
                                @if ($attachment->isImage())
                                    <img src="{{ asset('storage/'.$attachment->file_path) }}" class="img-fluid mb-1" alt="">
                                @else
                                    <i class="fas fa-file fa-2x mb-1"></i>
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
@endsection
