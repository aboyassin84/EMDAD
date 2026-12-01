@extends('layouts.app')
@section('title', 'الموردين')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0"><i class="fas fa-truck me-2"></i> إدارة الموردين</h4>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            @can('إضافة')
            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة مورد
            </button>
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الفئة</th>
                            <th>اسم المستفيد الثلاثي</th>
                            <th>الهاتف</th>
                            <th>المصرف</th>
                            <th>رقم الحساب</th>
                            <th>ملاحظات</th>
                            <th>الرصيد</th>
                            <th>الفواتير</th>
                            <th>عن طريق</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $supplier->name }}</td>
                                <td>{{ $supplier->category->name ?? '—' }}</td>
                                <td>{{ $supplier->beneficiary_name ?: '—' }}</td>
                                <td>{{ $supplier->phone ?: '—' }}</td>
                                <td>{{ $supplier->bank_name ?: '—' }}</td>
                                <td>{{ $supplier->account_number ?: '—' }}</td>
                                <td>{{ $supplier->notes ?: '—' }}</td>
                                <td class="fw-bold">@money($supplier->creditBalance())</td>
                                <td>{{ ($supplier->invoices_count ?? 0) + ($supplier->invoice_items_count ?? 0) }}</td>
                                <td>{{ $supplier->referred_by ?: '—' }}</td>
                                <td>
                                    @can('تعديل')
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $supplier->id }}">تعديل</button>
                                    @if (($supplier->invoices_count ?? 0) == 0 && ($supplier->invoice_items_count ?? 0) == 0)
                                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="d-inline" data-confirm-title="تأكيد حذف المورد">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">حذف</button>
                                    </form>
                                    @endif
                                    @endcan
                                </td>
                            </tr>
                            <div class="modal fade" id="editModal{{ $supplier->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h5 class="modal-title">تعديل المورد</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <label class="form-label">الاسم</label>
                                                <input class="form-control mb-2" name="name" value="{{ $supplier->name }}" required>
                                                <label class="form-label">الفئة</label>
                                                <select class="form-select mb-2" name="category_id" required>
                                                    <option value="">اختر الفئة</option>
                                                    @foreach ($categories as $category)
                                                        <option value="{{ $category->id }}" @selected($supplier->category_id == $category->id)>{{ $category->name }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="form-label">الاسم الثلاثي للمستفيد</label>
                                                <input class="form-control mb-2" name="beneficiary_name" value="{{ $supplier->beneficiary_name }}">
                                                <label class="form-label">الهاتف</label>
                                                <input class="form-control mb-2" name="phone" value="{{ $supplier->phone }}">
                                                <label class="form-label">المصرف</label>
                                                <input class="form-control mb-2" name="bank_name" value="{{ $supplier->bank_name }}">
                                                <label class="form-label">رقم الحساب</label>
                                                <input class="form-control mb-2" name="account_number" value="{{ $supplier->account_number }}">
                                                <label class="form-label">عن طريق مين</label>
                                                <input class="form-control mb-2" name="referred_by" value="{{ $supplier->referred_by }}" placeholder="مثال: مدير المبيعات / الموارد البشرية">
                                                <label class="form-label">ملاحظات</label>
                                                <textarea class="form-control" name="notes">{{ $supplier->notes }}</textarea>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-success">حفظ</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-header"><h5 class="modal-title">إضافة مورد</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">الاسم</label>
                    <input class="form-control mb-2" name="name" required>
                    <label class="form-label">الفئة</label>
                    <select class="form-select mb-2" name="category_id" required>
                        <option value="">اختر الفئة</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">الاسم الثلاثي للمستفيد</label>
                    <input class="form-control mb-2" name="beneficiary_name">
                    <label class="form-label">الهاتف</label>
                    <input class="form-control mb-2" name="phone">
                    <label class="form-label">المصرف</label>
                    <input class="form-control mb-2" name="bank_name">
                    <label class="form-label">رقم الحساب</label>
                    <input class="form-control mb-2" name="account_number">
                    <label class="form-label">عن طريق مين</label>
                    <input class="form-control mb-2" name="referred_by" placeholder="مثال: مدير المبيعات / الموارد البشرية">
                    <label class="form-label">ملاحظات</label>
                    <textarea class="form-control" name="notes"></textarea>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
