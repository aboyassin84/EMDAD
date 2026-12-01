<div class="modal fade" id="quickSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة مورد</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">الاسم</label>
                <input class="form-control mb-2" id="qsName">
                <label class="form-label">الهاتف</label>
                <input class="form-control" id="qsPhone">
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
                <input type="number" step="0.001" min="0" class="form-control" id="qiProfit" value="0">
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
            $.post('{{ route('quick.suppliers') }}', { name: $('#qsName').val(), phone: $('#qsPhone').val() })
                .done(function (res) {
                    appendSelectOption(document.getElementById('supplierSelect'), res.id, res.text);
                    bootstrap.Modal.getInstance(document.getElementById('quickSupplierModal')).hide();
                    $('#qsName,#qsPhone').val('');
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
                default_profit_percent: $('#qiProfit').val()
            }).done(function (res) {
                document.querySelectorAll('.item-select').forEach(function (select) {
                    const option = new Option(res.text, res.id, false, false);
                    option.dataset.profit = res.default_profit_percent;
                    option.dataset.unit = res.unit;
                    select.append(option);
                });
                const last = document.querySelector('#linesBody .invoice-line:last-child .item-select');
                if (last) {
                    last.value = res.id;
                    $(last).val(res.id).trigger('change');
                }
                bootstrap.Modal.getInstance(document.getElementById('quickItemModal')).hide();
                $('#qiName').val('');
                toastr.success(res.message);
            }).fail(fail);
        });
    });
});
</script>
