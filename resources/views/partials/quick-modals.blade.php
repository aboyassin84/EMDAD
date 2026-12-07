<div class="modal fade supplier-modal" id="quickSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-truck"></i> إضافة مورد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('suppliers.partials.form-fields', [
                    'named' => false,
                    'showNotes' => false,
                    'categories' => $categories ?? [],
                    'ids' => [
                        'name' => 'qsName',
                        'category_id' => 'qsCategory',
                        'phone' => 'qsPhone',
                        'referred_by' => 'qsReferred',
                        'beneficiary_name' => 'qsBeneficiary',
                        'bank_name' => 'qsBank',
                        'account_number' => 'qsAccount',
                    ],
                ])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="qsSave"><i class="fas fa-save me-1"></i> حفظ</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="quickItemModal" tabindex="-1" aria-labelledby="quickItemTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickItemTitle"><i class="fas fa-box"></i> صنف جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-bold" for="qiName">اسم الصنف</label>
                <input class="form-control mb-3 text-center" id="qiName" placeholder="مثال: شاشات LED">
                <label class="form-label fw-bold">الفئة</label>
                <div class="input-group">
                    <select class="form-select js-category-select" id="qiCategory">
                        <option value="">اختر الفئة</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-outline-primary js-open-quick-category" title="إضافة فئة">+</button>
                </div>
                <div class="form-text mt-2">السعر ونسبة الربح تُدخلان في سطر الفاتورة.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="qiSave">حفظ</button>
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
        var root = document.querySelector('#quickSupplierModal .sf-grid') || document.getElementById('quickSupplierModal');
        var save = function () {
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
                    $('#qsName,#qsBeneficiary,#qsPhone,#qsAccount,#qsReferred').val('');
                    $('#qsCategory,#qsBank').val('').trigger('change');
                    toastr.success(res.message);
                    (res.warnings || []).forEach(function (msg) { toastr.warning(msg); });
                }).fail(fail);
        };
        var ask = function (messages) {
            emdadConfirm({
                title: messages.length ? 'تنبيه: رقم مسجل مسبقاً' : 'تأكيد حفظ المورد',
                text: window.emdadSupplierDup
                    ? window.emdadSupplierDup.confirmText(messages)
                    : (messages[0] || undefined)
            }).then(function (r) {
                if (r.isConfirmed) save();
            });
        };
        if (window.emdadSupplierDup && root) {
            window.emdadSupplierDup.check(root).always(function (res) {
                var messages = (res && res.messages) || [];
                window.emdadSupplierDup.paint(root, res || {});
                ask(messages);
            });
        } else {
            ask([]);
        }
    });

    $('#qiSave').on('click', function () {
        emdadConfirm({ title: 'تأكيد حفظ الصنف' }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('{{ route('quick.items') }}', {
                name: $('#qiName').val(),
                category_id: $('#qiCategory').val()
            }).done(function (res) {
                window.invoiceItemCatalog = window.invoiceItemCatalog || [];
                window.invoiceItemCatalog.push({
                    id: res.id,
                    name: res.text,
                    category_name: res.category_name || '',
                    text: res.text,
                    category_id: res.category_id,
                    profit: 0,
                    unit: res.unit,
                    lastCost: '',
                    lastProfit: '',
                    lastDate: '',
                    lastInvoice: ''
                });
                const targetRow = window.lastInvoiceLine || document.querySelector('#linesBody .invoice-line:last-child');
                document.querySelectorAll('#linesBody .invoice-line').forEach(function (row) {
                    if (window.filterInvoiceItemsForRow) {
                        window.filterInvoiceItemsForRow(row, row === targetRow ? res.id : row.querySelector('.item-select')?.value);
                    }
                });
                const itemSel = targetRow ? targetRow.querySelector('.item-select') : null;
                if (itemSel) {
                    targetRow.dataset.skipAuto = '1';
                    itemSel.value = res.id;
                    $(itemSel).val(String(res.id)).trigger('change');
                    setTimeout(function () { delete targetRow.dataset.skipAuto; }, 0);
                }
                bootstrap.Modal.getInstance(document.getElementById('quickItemModal')).hide();
                $('#qiName').val('');
                toastr.success(res.message);
            }).fail(fail);
        });
    });

    const itemModal = document.getElementById('quickItemModal');
    if (itemModal) {
        if (itemModal.parentElement !== document.body) {
            document.body.appendChild(itemModal);
        }
        itemModal.addEventListener('show.bs.modal', function () {
            const cat = window.invoiceSupplierCategory ? window.invoiceSupplierCategory() : '';
            const catSel = document.getElementById('qiCategory');
            if (!catSel) return;
            if (cat) {
                catSel.value = cat;
                catSel.disabled = true;
                if (window.jQuery) jQuery(catSel).val(cat).trigger('change.select2').prop('disabled', true);
            } else {
                catSel.disabled = false;
                if (window.jQuery) jQuery(catSel).prop('disabled', false);
            }
        });
        itemModal.addEventListener('shown.bs.modal', function () {
            const name = document.getElementById('qiName');
            if (!name) return;
            setTimeout(function () {
                name.focus();
                name.select();
            }, 30);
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
