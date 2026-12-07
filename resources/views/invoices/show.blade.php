@extends('layouts.app')
@section('title', $invoice->number)

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">فاتورة {{ $invoice->number }}</h4>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-warning btn-sm">طباعة</a>
            @can('claims.view')
                @if ($invoice->claim)
                    <a href="{{ route('claims.documents', $invoice->claim) }}" class="btn btn-outline-light btn-sm">مستندات المطالبة</a>
                @endif
            @endcan
            <a href="{{ route('invoices.handover', $invoice) }}" class="btn btn-outline-warning btn-sm">محضر التسليم والاستلام</a>
            @if ($invoice->hasReturns())
                <a href="{{ route('invoices.return-handover', $invoice) }}" target="_blank" class="btn btn-outline-danger btn-sm">محضر استلام المرتجع</a>
            @endif
            @can('تعديل')
                @if ($invoice->canAmendItems())
                    <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-warning btn-sm"><i class="fas fa-pen"></i> {{ $invoice->mismatchesClaim() ? 'إكمال الأصناف' : 'تعديل الفاتورة' }}</a>
                @elseif ($invoice->isPaid())
                    <span class="badge bg-secondary">مسددة — غير قابلة للتعديل</span>
                @endif
            @endcan
        </div>
    </div>
    @include('partials.alerts')

    @if ($invoice->claim)
        <div class="alert alert-dark d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>مرتبطة بالمطالبة <a href="{{ route('claims.show', $invoice->claim) }}" class="text-warning fw-bold">{{ $invoice->claim->number }}</a> بقيمة @money($invoice->claim->total_cost)</div>
            <a href="{{ route('claims.show', $invoice->claim) }}" class="btn btn-sm btn-outline-light">عرض المطالبة</a>
        </div>
        @if ($invoice->notableShortfalls()->isNotEmpty())
            <div class="alert alert-info fw-bold">
                تم حفظ فرق السعر كاستكمال لمطالبة قادمة:
                @foreach ($invoice->notableShortfalls() as $gap)
                    {{ $gap->supplier?->name ?? 'مورد' }} @money($gap->amount){{ $loop->last ? '' : '، ' }}
                @endforeach
            </div>
        @elseif ($invoice->mismatchesClaim())
            <div class="alert alert-warning fw-bold">
                تنبيه: أصل أصناف الفاتورة (@money($invoice->originalGoodsCost())) غير مساوٍ لأصل مبالغ توريد الموردين في المطالبة (@money($invoice->claim->goodsSupplierTotal())).
                @if ($invoice->canAmendItems())
                    <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-dark ms-2">إكمال الأصناف</a>
                @endif
            </div>
        @endif
    @endif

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
                    <div class="small text-muted">الموردون</div>
                    <strong class="fs-6">{{ $invoice->suppliersLabel() }}</strong>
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

    @if ($invoice->relationLoaded('handovers') ? $invoice->handovers->isNotEmpty() || $invoice->hasPendingHandover() || $invoice->hasLegacyFullHandover() : true)
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">محاضر التسليم</div>
            <div class="p-3">
                @if ($invoice->handovers->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        @foreach ($invoice->handovers as $row)
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('invoices.handovers.show', [$invoice, $row]) }}" target="_blank">{{ $row->label() }} ({{ $row->items->count() }})</a>
                        @endforeach
                    </div>
                @endif
                @php $unbatched = $invoice->unbatchedHandoverItems(); @endphp
                @if ($invoice->hasLegacyFullHandover())
                    <div class="alert alert-warning fw-bold mb-2">
                        فاتورة قديمة: المحضر السابق كان يطبع كل الأصناف، لذلك ظهرت «مستلمة بالكامل» من غير ما تختار الموردين.
                    </div>
                    <a class="btn btn-primary" href="{{ route('invoices.handover', $invoice) }}">تقسيم الاستلام الآن</a>
                @elseif ($unbatched->isNotEmpty())
                    <div class="alert alert-warning fw-bold mb-2">متبقّي استلام {{ $unbatched->count() }} صنف — {{ $unbatched->map->supplierName()->unique()->implode('، ') }}</div>
                    <a class="btn btn-primary" href="{{ route('invoices.handover', $invoice) }}">طباعة محضر للمتبقّي</a>
                @else
                    <div class="text-success fw-bold">تم استلام كل الأصناف على محاضر الدفعات.</div>
                @endif
            </div>
        </div>
    @endif

    @include('invoices.partials.return-notice')
    @if ((float) $invoice->credit_applied > 0)
        <div class="alert alert-warning fw-bold">
            تم خصم رصيد مرتجع @money($invoice->credit_applied) من أصل الأصناف @money($invoice->originalGoodsCost()). إجمالي الفاتورة @money($invoice->total_cost).
        </div>
    @endif
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="invoice-sum-card original">
                <div class="label">إجمالي الفاتورة</div>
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
                        <th>#</th><th>المورد</th><th>الصنف</th><th>الكمية</th><th>المرتجع</th><th>سعر الشراء</th><th>نسبة الربح</th><th>صافي الربح</th><th>إجمالي الربح</th><th>الإجمالي الأصلي</th><th>بعد الربح</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $line)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $line->supplierName() }}</td>
                            <td class="fw-bold">{{ $line->item->name ?? '—' }}</td>
                            <td>@money($line->quantity)</td>
                            <td>@money($line->returnedQuantity())</td>
                            <td>@money($line->unit_cost)</td>
                            <td>@money($line->profit_percent) %</td>
                            <td>@money($line->unit_cost * $line->profit_percent / 100)</td>
                            <td>@money($line->netLineProfit())</td>
                            <td>@money($line->netLineCost())</td>
                            <td>@money($line->netLineAfter())</td>
                            <td>
                                @if ($line->remainingQuantity() > 0)
                                    <form method="POST" action="{{ route('invoices.returns.store', $invoice) }}" class="d-flex gap-1" data-confirm-title="تأكيد مرتجع المورد">
                                        @csrf
                                        <input type="hidden" name="purchase_invoice_item_id" value="{{ $line->id }}">
                                        <input type="number" step="0.001" min="0.001" max="{{ $line->remainingQuantity() }}" name="quantity" class="form-control form-control-sm" placeholder="كمية" required style="width:90px">
                                        <button class="btn btn-sm btn-outline-danger">مرتجع</button>
                                    </form>
                                @else
                                    <span class="small text-muted">أُرجع بالكامل</span>
                                @endif
                            </td>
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

    @php
        $supplierFiles = $invoice->attachments->whereNotNull('supplier_id')->groupBy('supplier_id');
        $generalFiles = $invoice->attachments->filter(fn ($file) => ! $file->supplier_id);
    @endphp
    @if ($supplierFiles->isNotEmpty())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">فواتير الموردين وصور التحويل</div>
            <div class="p-3">
                @foreach ($supplierFiles as $supplierId => $files)
                    <div class="mb-3 {{ ! $loop->last ? 'border-bottom pb-3' : '' }}">
                        <div class="fw-bold mb-2">{{ $files->first()->supplier->name ?? ($invoice->items->firstWhere('supplier_id', $supplierId)?->supplierName() ?? 'مورد') }}</div>
                        <div class="row g-2">
                            @foreach ($files as $attachment)
                                <div class="col-md-2">
                                    <a href="{{ route('invoices.attachments.download', [$invoice, $attachment]) }}" class="d-block border rounded p-2 text-center">
                                        @if ($attachment->isImage())
                                            <img src="{{ asset('storage/'.$attachment->file_path) }}" class="img-fluid mb-1" alt="">
                                        @else
                                            <i class="fas fa-file fa-2x mb-1"></i>
                                        @endif
                                        <div class="small text-muted">{{ $attachment->kindLabel() }}</div>
                                        <div class="small text-truncate">{{ $attachment->original_name }}</div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    @if ($generalFiles->count())
        <div class="emdad-panel">
            <div class="emdad-panel-head">المرفقات</div>
            <div class="p-3">
                <div class="row g-2">
                    @foreach ($generalFiles as $attachment)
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
