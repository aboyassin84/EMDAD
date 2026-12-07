@extends('layouts.app')
@section('title', 'المطالبات المالية')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-file-signature me-2"></i> المطالبات المالية</h4>
        <div class="small mt-1 opacity-75">مطالبة موردين لتحصيل الأسعار المعتمدة ثم الشراء، أو تمويل، أو مصروفات</div>
    </div>
    @include('partials.alerts')
    @include('reports.partials.stats', ['cards' => [
        ['label' => 'عدد المطالبات', 'value' => $stats['count'], 'tone' => 'original'],
        ['label' => 'إجمالي قيمة المطالبات', 'value' => \App\Support\Money::format($stats['total']), 'tone' => 'after'],
        ['label' => 'بدون فاتورة', 'value' => $stats['pending_count'], 'tone' => 'profit'],
        ['label' => 'قيمة المطالبات بدون فاتورة', 'value' => \App\Support\Money::format($stats['pending_total']), 'tone' => 'original'],
    ]])
    @can('إضافة')
    <a href="{{ route('claims.create', ['fresh' => 1]) }}" class="btn btn-primary mb-3 w-100">إصدار مطالبة جديدة</a>
    @endcan
    <form class="row g-2 mb-3 filter-bar" method="GET">
        <div class="col-md-6">
            <select name="supplier_id" class="form-select js-tom-select" placeholder="ابحث باسم المورد">
                <option value="">كل الموردين</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((int) $supplierId === (int) $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-dark flex-grow-1">عرض مطالبات المورد</button>
            @if ($supplierId)
                <a href="{{ route('claims.index') }}" class="btn btn-outline-dark">الكل</a>
            @endif
        </div>
    </form>
    <div class="emdad-panel">
        <div class="table-responsive">
            <table class="table table-bordered table-striped text-center DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>الرقم</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>المشروع</th>
                        <th>التفاصيل</th>
                        <th>قيمة المطالبة</th>
                        <th>الحالة</th>
                        <th>الفاتورة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($claims as $claim)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><a href="{{ route('claims.show', $claim) }}">{{ $claim->number }}</a></td>
                            <td>
                                <span class="badge {{ $claim->isFunding() ? 'bg-warning text-dark' : ($claim->isExpenses() ? 'bg-secondary' : 'bg-dark') }}">{{ $claim->typeLabel() }}</span>
                            </td>
                            <td>{{ $claim->claim_date->format('Y-m-d') }}</td>
                            <td>{{ $claim->project->name ?? '—' }}</td>
                            <td>
                                @if ($claim->isSuppliers())
                                    @php $supplierNames = $claim->suppliers->pluck('supplier_name')->unique()->filter()->values(); @endphp
                                    {{ $claim->suppliers_count }} مورد
                                    @if ($supplierNames->isNotEmpty())
                                        <div class="small text-muted text-truncate mx-auto" style="max-width: 280px" title="{{ $supplierNames->implode('، ') }}">{{ $supplierNames->implode('، ') }}</div>
                                    @endif
                                @elseif ($claim->isInvoices())
                                    {{ $claim->invoices_count }} فاتورة
                                @elseif ($claim->isExpenses())
                                    {{ $claim->expenses_count }} مصروف
                                @else
                                    —
                                @endif
                            </td>
                            <td class="fw-bold">@money($claim->total_cost)</td>
                            <td>
                                @if ($claim->isSettled())
                                    <span class="badge bg-success">مستلمة</span>
                                @else
                                    <span class="badge bg-info text-dark">صادرة</span>
                                @endif
                            </td>
                            <td>
                                @if ($claim->purchaseInvoice)
                                    <a href="{{ route('invoices.show', $claim->purchaseInvoice) }}">{{ $claim->purchaseInvoice->number }}</a>
                                    @if ($claim->purchaseInvoice->mismatchesClaim())
                                        <div class="small text-warning fw-bold">المبلغ غير متطابق</div>
                                    @endif
                                @elseif ($claim->isSuppliers())
                                    <span class="text-muted">بدون فاتورة</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <a class="btn btn-sm btn-info text-white" href="{{ route('claims.show', $claim) }}">عرض</a>
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('claims.documents', $claim) }}">مستندات</a>
                                <a class="btn btn-sm btn-warning" href="{{ route('claims.print', $claim) }}" target="_blank">طباعة</a>
                                @can('تعديل')
                                    @if ($claim->canDelete())
                                        <form method="POST" action="{{ route('claims.destroy', $claim) }}" class="d-inline" data-confirm-title="تأكيد حذف المطالبة بالكامل">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-danger">حذف</button>
                                        </form>
                                    @endif
                                @endcan
                                @can('purchase_invoices.create')
                                    @if ($claim->isSuppliers() && $claim->isSettled() && ! $claim->purchaseInvoice)
                                        <a class="btn btn-sm btn-primary" href="{{ route('invoices.create', ['claim' => $claim->id]) }}">فاتورة</a>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
