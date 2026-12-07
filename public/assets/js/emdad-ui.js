(function () {
    function isDeleteForm(form) {
        const methodField = form.querySelector('input[name="_method"]');
        const spoof = methodField ? String(methodField.value).toUpperCase() : '';
        return spoof === 'DELETE' || (form.getAttribute('data-confirm-type') || '') === 'delete';
    }

    window.emdadConfirm = function (opts) {
        opts = opts || {};
        const isDelete = !!opts.isDelete;
        return Swal.fire({
            title: opts.title || (isDelete ? 'تأكيد الحذف' : 'تأكيد الحفظ'),
            html: '<p class="mb-0">' + (opts.text || (isDelete
                ? 'لن يمكن التراجع عن هذا الإجراء بعد التنفيذ.'
                : 'يرجى مراجعة البيانات ثم تأكيد الحفظ.')) + '</p>',
            icon: isDelete ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: opts.confirmText || (isDelete ? 'نعم، تأكيد' : 'نعم، حفظ'),
            cancelButtonText: 'إلغاء',
            confirmButtonColor: isDelete ? '#8b1e1e' : '#1a2140',
            cancelButtonColor: '#6c757d',
            reverseButtons: true,
            focusCancel: true,
            heightAuto: false,
            input: undefined,
            customClass: {
                popup: 'emdad-swal',
                title: 'emdad-swal-title',
                confirmButton: 'emdad-swal-ok',
                cancelButton: 'emdad-swal-cancel'
            }
        });
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-no-confirm')) return;
        if (form.dataset.emdadConfirmed === '1') return;

        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') return;

        const action = (form.getAttribute('action') || '').toLowerCase();
        if (action.indexOf('/login') !== -1 || action.indexOf('/logout') !== -1) return;

        e.preventDefault();
        const isDelete = isDeleteForm(form);
        window.emdadConfirm({
            isDelete: isDelete,
            title: form.getAttribute('data-confirm-title') || undefined,
            text: form.getAttribute('data-confirm-text') || undefined
        }).then(function (result) {
            if (!result.isConfirmed) return;
            form.dataset.emdadConfirmed = '1';
            const draftKey = form.getAttribute('data-draft-key');
            if (draftKey && window.emdadDraft) {
                window.emdadDraft.clear(draftKey);
            }
            HTMLFormElement.prototype.submit.call(form);
        });
    }, true);

    function polishModals() {
        document.querySelectorAll('.modal').forEach(function (modal) {
            const header = modal.querySelector('.modal-header');
            if (!header) return;
            header.classList.add('emdad-modal-header');
            const title = header.querySelector('.modal-title');
            if (title && !title.querySelector('.emdad-mh-icon')) {
                const text = (title.textContent || '').trim();
                let icon = 'fa-pen-to-square';
                if (text.indexOf('إضافة') !== -1) icon = 'fa-circle-plus';
                else if (text.indexOf('تعديل') !== -1) icon = 'fa-pen';
                else if (text.indexOf('حذف') !== -1) icon = 'fa-trash';
                else if (text.indexOf('مرفق') !== -1 || text.indexOf('صورة') !== -1) icon = 'fa-image';
                else if (text.indexOf('مطالبة') !== -1) icon = 'fa-file-invoice';
                title.insertAdjacentHTML('afterbegin', '<i class="fas ' + icon + ' emdad-mh-icon"></i> ');
            }
        });
    }

    function firstModalField(modal) {
        const nodes = modal.querySelectorAll('input, select, textarea');
        let file = null;
        for (let i = 0; i < nodes.length; i++) {
            const el = nodes[i];
            const type = (el.type || '').toLowerCase();
            if (el.disabled || el.readOnly) continue;
            if (['hidden', 'checkbox', 'radio', 'button', 'submit', 'reset', 'image'].indexOf(type) !== -1) continue;
            if (el.classList.contains('select2-search__field') || el.classList.contains('ts-wrapper')) continue;
            if (el.closest('.select2-container') || el.closest('.ts-dropdown')) continue;
            if (type === 'file') {
                if (!file) file = el;
                continue;
            }
            if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') {
                if (!(window.jQuery && window.jQuery(el).data('select2')) && !el.tomselect) continue;
            }
            return el;
        }
        return file;
    }

    function focusModalField(el) {
        if (!el) return;
        try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
        if (typeof el.select === 'function' && /^(text|search|tel|url|email|password|number)$/i.test(el.type || '')) {
            try { el.select(); } catch (e) {}
        }
        if (window.jQuery) {
            const $el = window.jQuery(el);
            if ($el.data('select2')) {
                $el.select2('focus');
            }
        }
        if (el.tomselect) {
            el.tomselect.focus();
        }
    }

    document.addEventListener('shown.bs.modal', function (event) {
        const modal = event.target;
        if (!(modal instanceof HTMLElement) || !modal.classList.contains('modal')) return;
        setTimeout(function () {
            focusModalField(firstModalField(modal));
        }, 40);
    });

    document.addEventListener('DOMContentLoaded', polishModals);
})();
