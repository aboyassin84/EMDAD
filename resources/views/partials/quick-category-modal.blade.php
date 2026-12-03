<div class="modal fade" id="quickCategoryModal" tabindex="-1" data-url="{{ route('quick.categories') }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة فئة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">اسم الفئة</label>
                <input class="form-control" id="qcName" placeholder="مثال: شاشات">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="qcSave">حفظ</button>
            </div>
        </div>
    </div>
</div>
