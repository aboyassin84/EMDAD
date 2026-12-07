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
            <button class="btn btn-primary mb-3 w-100" type="button" id="addSupplierBtn"
                data-bs-toggle="modal" data-bs-target="#supplierModal">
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
                                    <button type="button" class="btn btn-warning btn-sm js-edit-supplier"
                                        data-id="{{ $supplier->id }}"
                                        data-action="{{ route('suppliers.update', $supplier) }}"
                                        data-name="{{ $supplier->name }}"
                                        data-category="{{ $supplier->category_id }}"
                                        data-phone="{{ $supplier->phone }}"
                                        data-referred="{{ $supplier->referred_by }}"
                                        data-beneficiary="{{ $supplier->beneficiary_name }}"
                                        data-bank="{{ $supplier->bank_name }}"
                                        data-account="{{ $supplier->account_number }}"
                                        data-notes="{{ $supplier->notes }}">تعديل</button>
                                    @if (($supplier->invoices_count ?? 0) == 0 && ($supplier->invoice_items_count ?? 0) == 0)
                                    <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="d-inline" data-confirm-title="تأكيد حذف المورد">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">حذف</button>
                                    </form>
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
</div>

<div class="modal fade supplier-modal" id="supplierModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" id="supplierForm" class="js-supplier-dup-form" data-no-confirm action="{{ route('suppliers.store') }}">
                @csrf
                <input type="hidden" name="_method" id="supplierMethod" value="POST">
                <input type="hidden" id="sfIgnore" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="supplierModalTitle"><i class="fas fa-truck"></i> إضافة مورد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('suppliers.partials.form-fields', ['categories' => $categories])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button class="btn btn-primary" id="supplierSaveBtn"><i class="fas fa-save me-1"></i> حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const storeUrl = @json(route('suppliers.store'));
    const modalEl = document.getElementById('supplierModal');
    const form = document.getElementById('supplierForm');
    const method = document.getElementById('supplierMethod');
    const title = document.getElementById('supplierModalTitle');
    const saveBtn = document.getElementById('supplierSaveBtn');

    function field(id) { return document.getElementById(id); }
    function setVal(id, value) {
        const el = field(id);
        if (!el) return;
        $(el).val(value || '').trigger('change');
    }

    function showModal() {
        const instance = (bootstrap.Modal.getInstance && bootstrap.Modal.getInstance(modalEl)) || new bootstrap.Modal(modalEl);
        instance.show();
    }

    function resetForm() {
        form.reset();
        form.action = storeUrl;
        method.value = 'POST';
        if (field('sfIgnore')) field('sfIgnore').value = '';
        title.innerHTML = '<i class="fas fa-truck"></i> إضافة مورد';
        saveBtn.className = 'btn btn-primary';
        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> حفظ';
        ['sfName','sfCategory','sfPhone','sfReferred','sfBeneficiary','sfBank','sfAccount','sfNotes'].forEach(function (id) {
            setVal(id, '');
        });
    }

    document.getElementById('addSupplierBtn')?.addEventListener('click', function () {
        resetForm();
    });

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('.js-edit-supplier');
        if (!btn) return;
        resetForm();
        form.action = btn.dataset.action;
        method.value = 'PUT';
        if (field('sfIgnore')) field('sfIgnore').value = btn.dataset.id || '';
        title.innerHTML = '<i class="fas fa-pen"></i> تعديل المورد';
        saveBtn.className = 'btn btn-warning';
        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> حفظ التعديل';
        setVal('sfName', btn.dataset.name);
        setVal('sfCategory', btn.dataset.category);
        setVal('sfPhone', btn.dataset.phone);
        setVal('sfReferred', btn.dataset.referred);
        setVal('sfBeneficiary', btn.dataset.beneficiary);
        const bank = btn.dataset.bank || '';
        const bankEl = field('sfBank');
        if (bank && bankEl && ![].some.call(bankEl.options, function (o) { return o.value === bank; })) {
            bankEl.append(new Option(bank, bank, true, true));
        }
        setVal('sfBank', bank);
        setVal('sfAccount', btn.dataset.account);
        setVal('sfNotes', btn.dataset.notes);
        showModal();
    });
})();
</script>
@endpush
