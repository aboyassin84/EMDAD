@extends('layouts.app')
@section('title', $claim->number)

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('claims.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">مطالبة {{ $claim->typeLabel() }} {{ $claim->number }}</h4>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-outline-light btn-sm">مستندات المطالبة</a>
            <a href="{{ route('claims.print', $claim) }}" class="btn btn-warning btn-sm" target="_blank">طباعة المطالبة</a>
            @can('تعديل')
                @unless ($claim->isSettled())
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#settleModal">تأكيد الاستلام</button>
                @endunless
            @endcan
            @can('purchase_invoices.create')
                @if ($claim->isSuppliers() && $claim->isSettled() && ! $claim->purchaseInvoice)
                    <a href="{{ route('invoices.create', ['claim' => $claim->id]) }}" class="btn btn-primary btn-sm">إضافة فاتورة هذه المطالبة</a>
                @endif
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
                <div class="k">المشروع</div>
                <div class="v">{{ $claim->project->name ?? '—' }}</div>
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
                @elseif ($claim->isSuppliers())
                    <div class="k">عدد الموردين</div>
                    <div class="v">{{ $claim->suppliers->count() }}</div>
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
    @elseif ($claim->isSuppliers())
        <div class="claim-note">
            <span class="ico"><i class="fas fa-truck"></i></span>
            <div>
                1) اطبع المطالبة وسلّمها للإدارة. 2) بعد استلام الفلوس أكّد الاستلام. 3) بعد الشراء أضف فاتورة المطالبة وارفع فاتورة وتحويل كل مورد من صفحة المستندات.
                @if ($claim->treasury_deposit_id)
                    <div class="mt-1">تم الربط بإيداع الخزينة رقم <strong>{{ $claim->deposit->number ?? $claim->treasury_deposit_id }}</strong>.</div>
                @endif
            </div>
        </div>
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">موردو المطالبة — إجمالي كل مورد (الأصناف تُدخل في الفاتورة لاحقاً)</div>
            @if ($claim->canEditSuppliers())
                <form method="POST" action="{{ route('claims.suppliers.update', $claim) }}" data-confirm-title="تأكيد تعديل موردي المطالبة">
                    @csrf @method('PUT')
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th><th>المورد</th><th>المصرف</th><th>رقم الحساب</th><th>اسم المستفيد</th><th>البيان</th><th>المبلغ</th><th>رصيد مستخدم</th><th>المطالب به</th><th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($claim->suppliers as $i => $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-bold">
                                            {{ $row->supplier_name }}
                                            <input type="hidden" name="supplier_lines[{{ $i }}][id]" value="{{ $row->id }}">
                                            <input type="hidden" name="supplier_lines[{{ $i }}][supplier_id]" value="{{ $row->supplier_id }}">
                                        </td>
                                        <td>{{ $row->bank_name ?: '—' }}</td>
                                        <td>{{ $row->account_number ?: '—' }}</td>
                                        <td>{{ $row->beneficiary_name ?: '—' }}</td>
                                        <td><input type="text" name="supplier_lines[{{ $i }}][description]" class="form-control form-control-sm" value="{{ $row->description }}"></td>
                                        <td><input type="number" step="0.001" min="0.001" name="supplier_lines[{{ $i }}][amount]" class="form-control form-control-sm" value="{{ $row->amount }}" required></td>
                                        <td>@money($row->credit_applied)</td>
                                        <td class="fw-bold">@money($row->netAmount())</td>
                                        <td>
                                            <button form="del-sup-{{ $row->id }}" class="btn btn-sm btn-outline-danger">حذف</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3"><button class="btn btn-primary">حفظ تعديلات الموردين</button></div>
                </form>
                @foreach ($claim->suppliers as $row)
                    <form id="del-sup-{{ $row->id }}" method="POST" action="{{ route('claims.suppliers.destroy', [$claim, $row]) }}" data-confirm-title="تأكيد حذف المورد من المطالبة">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
            @else
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th><th>المورد</th><th>المصرف</th><th>رقم الحساب</th><th>اسم المستفيد</th><th>البيان</th><th>المبلغ</th><th>رصيد مستخدم</th><th>المطالب به</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($claim->suppliers as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-bold">{{ $row->supplier_name }}</td>
                                    <td>{{ $row->bank_name ?: '—' }}</td>
                                    <td>{{ $row->account_number ?: '—' }}</td>
                                    <td>{{ $row->beneficiary_name ?: '—' }}</td>
                                    <td>{{ $row->description ?: '—' }}</td>
                                    <td>@money($row->amount)</td>
                                    <td>@money($row->credit_applied)</td>
                                    <td class="fw-bold">@money($row->netAmount())</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($claim->expenses->isNotEmpty())
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">مصروفات ضمن المطالبة</div>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-dark"><tr><th>#</th><th>البيان</th><th>المبلغ</th></tr></thead>
                        <tbody>
                            @foreach ($claim->expenses as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->expense->title ?? '—' }}</td>
                                    <td>@money($row->frozen_amount)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        @if ($claim->purchaseInvoice)
            @php $linked = $claim->purchaseInvoice; @endphp
            <div class="emdad-panel mb-3">
                <div class="emdad-panel-head">فاتورة المطالبة</div>
                <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        الفاتورة <a href="{{ route('invoices.show', $linked) }}" class="fw-bold">{{ $linked->number }}</a>
                        — الإجمالي الأصلي <strong>@money($linked->total_cost)</strong>
                    </div>
                    <a href="{{ route('invoices.show', $linked) }}" class="btn btn-sm btn-info text-white">عرض الفاتورة</a>
                </div>
            </div>
            @if ($linked->mismatchesClaim())
                <div class="alert alert-warning fw-bold">
                    تنبيه: إجمالي الموردين في المطالبة (@money($claim->supplierTotal())) غير مساوٍ لإجمالي الفاتورة الأصلي (@money($linked->total_cost)).
                </div>
            @endif
        @endif
    @elseif ($claim->isExpenses())
        @if ($claim->relatedClaim)
            <div class="claim-note"><span class="ico"><i class="fas fa-link"></i></span><div>مرتبطة بالمطالبة <a href="{{ route('claims.show', $claim->relatedClaim) }}">{{ $claim->relatedClaim->number }}</a></div></div>
        @endif
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">مصروفات المطالبة</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center">
                    <thead class="table-dark"><tr><th>#</th><th>الرقم</th><th>البيان</th><th>المبلغ</th><th>ربح %</th><th>الربح</th><th>بعد الربح</th></tr></thead>
                    <tbody>
                        @foreach ($claim->expenses as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $row->expense->number ?? '—' }}</td>
                                <td>{{ $row->expense->title ?? '—' }}</td>
                                <td>@money($row->frozen_amount)</td>
                                <td>@money($row->profit_percent) %</td>
                                <td>@money($row->frozen_profit)</td>
                                <td>@money($row->frozen_after)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($claim->isInvoices())
        <div class="emdad-panel mb-3">
            <div class="emdad-panel-head">فواتير المطالبة</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th><th>الفاتورة</th><th>المشروع</th><th>المورد</th><th>الإجمالي الأصلي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claim->invoices as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><a href="{{ route('invoices.show', $row->invoice) }}">{{ $row->invoice->number ?? '—' }}</a></td>
                                <td>{{ $row->invoice->project->name ?? '—' }}</td>
                                <td>{{ $row->invoice?->suppliersLabel() ?? '—' }}</td>
                                <td>@money($row->frozen_total_cost)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @endif

    @if ($claim->notes)
        <div class="claim-note">
            <span class="ico"><i class="fas fa-note-sticky"></i></span>
            <div>{{ $claim->notes }}</div>
        </div>
    @endif

    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head d-flex justify-content-between align-items-center">
            <span>مستندات المطالبة</span>
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-sm btn-warning">فتح صفحة المستندات</a>
        </div>
        <div class="p-3">
            @php $gaps = $claim->attachmentGaps(); @endphp
            @if ($gaps !== [])
                <div class="text-danger fw-bold mb-2">ناقص: {{ implode('، ', $gaps) }}</div>
            @else
                <div class="text-muted mb-2">ارفع المطالبة الأصلية والمحضر الموقع وفاتورة وتحويل كل مورد من صفحة المستندات.</div>
            @endif
            <a href="{{ route('claims.documents', $claim) }}" class="btn btn-dark">إدارة كل المستندات من مكان واحد</a>
        </div>
    </div>
</div>

@unless ($claim->isSettled())
<div class="modal fade" id="settleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('claims.settle', $claim) }}" enctype="multipart/form-data" data-confirm-title="تأكيد استلام مبلغ المطالبة">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">المبلغ المستلم فعلياً</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>المبلغ المطالب به: <strong>@money($claim->total_cost)</strong></p>
                    <label class="form-label">المبلغ الذي استلمته</label>
                    <input type="number" step="0.001" min="0.001" name="received_amount" class="form-control form-control-lg" value="{{ $claim->total_cost }}" required>
                    <div class="form-text">يمكن أن يكون أكبر أو أصغر من المطالبة (مثال: طالبت بـ 100 واستلمت 80 أو 120). المستندات تُرفع من صفحة مستندات المطالبة بعد التأكيد.</div>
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
