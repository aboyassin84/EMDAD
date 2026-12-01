<div class="modal fade" id="quickSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة مورد</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">الاسم</label>
                <input class="form-control mb-2" id="qsName">
                <label class="form-label">الفئة</label>
                <select class="form-select mb-2" id="qsCategory">
                    <option value="">اختر الفئة</option>
                    @foreach ($categories ?? [] as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <label class="form-label">الاسم الثلاثي للمستفيد</label>
                <input class="form-control mb-2" id="qsBeneficiary">
                <label class="form-label">الهاتف</label>
                <input class="form-control mb-2" id="qsPhone">
                <label class="form-label">المصرف</label>
                <input class="form-control mb-2" id="qsBank">
                <label class="form-label">رقم الحساب</label>
                <input class="form-control mb-2" id="qsAccount">
                <label class="form-label">عن طريق مين</label>
                <input class="form-control" id="qsReferred" placeholder="مثال: مدير المبيعات / الموارد البشرية">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="qsSave">حفظ</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="quickItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة صنف</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">اسم الصنف</label>
                <input class="form-control mb-2" id="qiName">
                <label class="form-label">الفئة</label>
                <div class="input-group mb-2">
                    <select class="form-select" id="qiCategory">
                        <option value="">اختر الفئة</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCategoryModal">+</button>
                </div>
                <label class="form-label">الوحدة</label>
                <input class="form-control mb-2" id="qiUnit" value="قطعة">
                <label class="form-label">نسبة الربح الافتراضية %</label>
                <input type="number" step="0.001" min="0" class="form-control mb-2" id="qiProfit" value="0">
                <label class="form-label">سعر الشراء</label>
                <input type="number" step="0.001" min="0" class="form-control" id="qiCost" placeholder="يُملأ في سطر الفاتورة">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="qiSave">حفظ</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="quickCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة فئة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">اسم الفئة</label>
                <input class="form-control" id="qcName">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="qcSave">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function fail(xhr) {
        var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'تعذر الحفظ';
        if (Array.isArray(msg)) msg = msg[0];
        toastr.error(msg);
    }

    $('#qsSave').on('click', function () {
        emdadConfirm({ title: 'تأكيد حفظ المورد' }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('{{ route('quick.suppliers') }}', {
                name: $('#qsName').val(),
                category_id: $('#qsCategory').val(),
                beneficiary_name: $('#qsBeneficiary').val(),
                phone: $('#qsPhone').val(),
                bank_name: $('#qsBank').val(),
                account_number: $('#qsAccount').val(),
                referred_by: $('#qsReferred').val()
            })
                .done(function (res) {
                    if (window.appendSupplierToLines) {
                        window.appendSupplierToLines(res.id, res.text, { category_id: res.category_id });
                    } else if (typeof appendSelectOption === 'function' && document.getElementById('supplierSelect')) {
                        appendSelectOption(document.getElementById('supplierSelect'), res.id, res.text);
                    }
                    document.querySelectorAll('.claim-supplier').forEach(function (select) {
                        if ([].some.call(select.options, function (o) { return String(o.value) === String(res.id); })) return;
                        const opt = new Option(res.text, res.id, false, false);
                        opt.dataset.bank = res.bank_name || '';
                        opt.dataset.account = res.account_number || '';
                        opt.dataset.beneficiary = res.beneficiary_name || '';
                        select.append(opt);
                    });
                    bootstrap.Modal.getInstance(document.getElementById('quickSupplierModal')).hide();
                    $('#qsName,#qsBeneficiary,#qsPhone,#qsBank,#qsAccount,#qsReferred').val('');
                    $('#qsCategory').val('');
                    toastr.success(res.message);
                }).fail(fail);
        });
    });

    $('#qcSave').on('click', function () {
        emdadConfirm({ title: 'تأكيد حفظ الفئة' }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('{{ route('quick.categories') }}', { name: $('#qcName').val() })
                .done(function (res) {
                    appendSelectOption(document.getElementById('qiCategory'), res.id, res.text);
                    bootstrap.Modal.getInstance(document.getElementById('quickCategoryModal')).hide();
                    $('#qcName').val('');
                    toastr.success(res.message);
                }).fail(fail);
        });
    });

    $('#qiSave').on('click', function () {
        emdadConfirm({ title: 'تأكيد حفظ الصنف' }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('{{ route('quick.items') }}', {
                name: $('#qiName').val(),
                category_id: $('#qiCategory').val(),
                unit: $('#qiUnit').val(),
                default_profit_percent: $('#qiProfit').val(),
                purchase_price: $('#qiCost').val()
            }).done(function (res) {
                window.invoiceItemCatalog = window.invoiceItemCatalog || [];
                window.invoiceItemCatalog.push({
                    id: res.id,
                    name: res.text,
                    category_name: res.category_name || '',
                    text: res.category_name ? res.text + ' (' + res.category_name + ')' : res.text,
                    category_id: res.category_id,
                    profit: res.default_profit_percent,
                    unit: res.unit,
                    lastCost: res.purchase_price != null ? res.purchase_price : '',
                    lastProfit: '',
                    lastDate: '',
                    lastInvoice: ''
                });
                const lastRow = document.querySelector('#linesBody .invoice-line:last-child');
                document.querySelectorAll('#linesBody .invoice-line').forEach(function (row) {
                    if (window.filterInvoiceItemsForRow) {
                        window.filterInvoiceItemsForRow(row, row === lastRow ? res.id : row.querySelector('.item-select')?.value);
                    }
                });
                const last = lastRow ? lastRow.querySelector('.item-select') : null;
                if (last) {
                    lastRow.dataset.skipAuto = '1';
                    last.value = res.id;
                    $(last).val(String(res.id)).trigger('change');
                    if (res.purchase_price != null && lastRow.querySelector('.cost')) {
                        lastRow.querySelector('.cost').value = res.purchase_price;
                        lastRow.querySelector('.profit').value = res.default_profit_percent || 0;
                        lastRow.querySelector('.qty, .cost, .profit').dispatchEvent(new Event('input'));
                    }
                    setTimeout(function () { delete lastRow.dataset.skipAuto; }, 0);
                }
                bootstrap.Modal.getInstance(document.getElementById('quickItemModal')).hide();
                $('#qiName,#qiCost').val('');
                toastr.success(res.message);
            }).fail(fail);
        });
    });

    const itemModal = document.getElementById('quickItemModal');
    if (itemModal) {
        itemModal.addEventListener('show.bs.modal', function () {
            const cat = window.invoiceSupplierCategory ? window.invoiceSupplierCategory() : '';
            const catSel = document.getElementById('qiCategory');
            if (!catSel) return;
            if (cat) {
                catSel.value = cat;
                catSel.disabled = true;
                if (window.jQuery) jQuery(catSel).val(cat).trigger('change').prop('disabled', true);
            } else {
                catSel.disabled = false;
                if (window.jQuery) jQuery(catSel).prop('disabled', false);
            }
        });
        itemModal.addEventListener('hidden.bs.modal', function () {
            const catSel = document.getElementById('qiCategory');
            if (catSel) {
                catSel.disabled = false;
                if (window.jQuery) jQuery(catSel).prop('disabled', false);
            }
        });
    }
});
</script>
