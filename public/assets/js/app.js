window.$ = window.jQuery;

window.emdadDraft = {
    key: function (name) {
        return 'emdad.form.' + name;
    },
    readStore: function (store, name) {
        try {
            return JSON.parse(store.getItem(this.key(name)) || 'null');
        } catch (e) {
            return null;
        }
    },
    load: function (name) {
        return this.readStore(localStorage, name) || this.readStore(sessionStorage, name);
    },
    save: function (name, payload) {
        try {
            const json = JSON.stringify({ t: Date.now(), data: payload });
            localStorage.setItem(this.key(name), json);
            sessionStorage.setItem(this.key(name), json);
        } catch (e) {}
    },
    clear: function (name) {
        try { localStorage.removeItem(this.key(name)); } catch (e) {}
        try { sessionStorage.removeItem(this.key(name)); } catch (e) {}
    },
    unpack: function (name, stamp) {
        const packed = this.load(name);
        if (!packed || !packed.data) return null;
        if (stamp !== undefined && Number(packed.data.stamp || 0) !== Number(stamp)) return null;
        return packed.data;
    },
    bind: function (form, name, collect) {
        if (!form || !name || typeof collect !== 'function') return;
        form.setAttribute('data-draft-key', name);
        const persistNow = function () {
            try {
                window.emdadDraft.save(name, collect());
            } catch (e) {}
        };
        const persist = function () {
            clearTimeout(form._emdadDraftTimer);
            form._emdadDraftTimer = setTimeout(persistNow, 100);
        };
        form.addEventListener('input', persist, true);
        form.addEventListener('change', persist, true);
        document.addEventListener('change', function (e) {
            if (form.contains(e.target)) persist();
        });
        if (window.jQuery) {
            jQuery(document).on('change.select2', function (e) {
                if (form.contains(e.target)) persist();
            });
        }
        window.addEventListener('beforeunload', persistNow);
        window.addEventListener('pagehide', persistNow);
        if (form._emdadDraftInterval) clearInterval(form._emdadDraftInterval);
        form._emdadDraftInterval = setInterval(persistNow, 700);
        persistNow();
    }
};

window.emdadSupplierShortfall = {
    map: {},
    money: function (n) {
        return (Math.round((parseFloat(n) || 0) * 1000) / 1000).toFixed(3);
    },
    pool: function (row) {
        const id = window.emdadSupplierCredit.supplierId(row);
        if (id && this.map) {
            const mapped = this.map[id] ?? this.map[String(id)];
            if (mapped != null && mapped !== '') {
                return parseFloat(mapped) || 0;
            }
        }
        const sel = row.querySelector('.claim-supplier');
        if (sel) {
            const opt = sel.options[sel.selectedIndex];
            return parseFloat(opt && (opt.getAttribute('data-shortfall') || opt.dataset.shortfall)) || 0;
        }
        const hid = row.querySelector('.claim-supplier-id');
        return parseFloat(hid && (hid.getAttribute('data-shortfall') || hid.dataset.shortfall)) || 0;
    },
    applyRow: function (row, fillAmount) {
        const pool = this.pool(row);
        const box = row.querySelector('.claim-completion');
        const amt = row.querySelector('.claim-amt');
        const desc = row.querySelector('[name*="[description]"]');
        const note = row.querySelector('.claim-shortfall-note');
        const wrap = row.querySelector('.claim-completion-wrap');
        if (wrap) wrap.classList.toggle('d-none', pool <= 0.0005);
        if (pool <= 0.0005) {
            if (box) box.checked = false;
            if (note) {
                note.classList.add('d-none');
                note.textContent = '';
            }
            return;
        }
        if (box && fillAmount) box.checked = true;
        const completing = box ? box.checked : true;
        if (completing && amt && (fillAmount || !amt.value)) {
            amt.value = this.money(pool);
        }
        if (completing && desc && fillAmount && !desc.value) {
            desc.value = 'استكمال فرق سعر سابق';
        }
        if (note) {
            note.classList.remove('d-none');
            note.textContent = completing
                ? 'استكمال فرق سابق ' + this.money(pool) + ' — فلوس فقط بدون كمية في محضر التسليم'
                : 'لهذا المورد فرق سابق ' + this.money(pool) + ' — فعّل الاستكمال لنقله تلقائياً';
        }
    }
};

window.emdadSupplierCredit = {
    map: {},
    money: function (n) {
        return (Math.round((parseFloat(n) || 0) * 1000) / 1000).toFixed(3);
    },
    supplierId: function (row) {
        return row.querySelector('.claim-supplier')?.value || row.querySelector('.claim-supplier-id')?.value || '';
    },
    pool: function (row) {
        const id = this.supplierId(row);
        if (id && this.map) {
            const mapped = this.map[id] ?? this.map[String(id)];
            if (mapped != null && mapped !== '') {
                return parseFloat(mapped) || 0;
            }
        }
        const sel = row.querySelector('.claim-supplier');
        if (sel) {
            const opt = sel.options[sel.selectedIndex];
            const fromOpt = parseFloat(opt && (opt.getAttribute('data-credit') || opt.dataset.credit)) || 0;
            if (fromOpt > 0) return fromOpt;
        }
        const hid = row.querySelector('.claim-supplier-id');
        return parseFloat(hid && (hid.getAttribute('data-credit') || hid.dataset.credit)) || 0;
    },
    applyAll: function (root) {
        const body = root || document.getElementById('claimSuppliersBody');
        if (!body) return 0;
        const used = {};
        let netTotal = 0;
        body.querySelectorAll('.claim-sup-row').forEach(function (row) {
            const id = window.emdadSupplierCredit.supplierId(row);
            const gross = parseFloat(row.querySelector('.claim-amt')?.value) || 0;
            const skipCredit = row.querySelector('.claim-completion')?.checked;
            const pool = skipCredit ? 0 : window.emdadSupplierCredit.pool(row);
            const already = used[id] || 0;
            const remaining = id ? Math.max(0, pool - already) : 0;
            const applied = id ? Math.min(remaining, Math.max(0, gross)) : 0;
            if (id) used[id] = already + applied;
            const creditInput = row.querySelector('.claim-credit');
            if (creditInput) creditInput.value = window.emdadSupplierCredit.money(applied);
            const net = Math.max(0, gross - applied);
            netTotal += net;
            const netEl = row.querySelector('.claim-net');
            if (netEl) netEl.textContent = window.emdadSupplierCredit.money(net);
            const note = row.querySelector('.claim-credit-note');
            if (note) {
                if (applied > 0.0005) {
                    note.classList.remove('d-none');
                    note.textContent = 'أصل المبلغ ' + window.emdadSupplierCredit.money(gross)
                        + ' − مرتجع ' + window.emdadSupplierCredit.money(applied)
                        + ' = صافي تحويل ' + window.emdadSupplierCredit.money(net);
                } else if (pool > 0.0005) {
                    note.classList.remove('d-none');
                    note.textContent = 'رصيد مرتجع متاح ' + window.emdadSupplierCredit.money(pool) + ' — أدخل أصل مبلغ الفاتورة ليُخصم تلقائياً';
                } else {
                    note.classList.add('d-none');
                    note.textContent = '';
                }
            }
        });
        return netTotal;
    },
    notify: function (row) {
        const pool = this.pool(row);
        const id = this.supplierId(row);
        const note = row.querySelector('.claim-credit-note');
        if (!id || pool <= 0.0005) {
            if (note && !(parseFloat(row.querySelector('.claim-amt')?.value) > 0)) {
                note.classList.add('d-none');
                note.textContent = '';
            }
            return;
        }
        if (note && !(parseFloat(row.querySelector('.claim-amt')?.value) > 0.0005)) {
            note.classList.remove('d-none');
            note.textContent = 'رصيد مرتجع متاح ' + this.money(pool) + ' — أدخل أصل مبلغ الفاتورة ليُخصم تلقائياً';
        }
        if (row.dataset.creditWarned === String(id)) return;
        row.dataset.creditWarned = String(id);
        if (window.toastr) {
            toastr.info('لدينا مرتجع غير مسوّى عند هذا المورد بمبلغ ' + this.money(pool) + '. أدخل أصل مبلغ الفاتورة ليُخصم المرتجع تلقائياً.');
        }
    }
};

window.appendCategoryOption = function (id, text, preferSelect) {
    document.querySelectorAll('select.js-category-select').forEach(function (select) {
        if ([].some.call(select.options, function (o) { return String(o.value) === String(id); })) {
            return;
        }
        select.append(new Option(text, id, false, false));
    });
    const target = preferSelect || window._emdadCategoryTarget;
    if (target) {
        target.disabled = false;
        target.value = String(id);
        if (window.jQuery) {
            jQuery(target).prop('disabled', false).val(String(id)).trigger('change');
        }
    }
};

document.addEventListener('click', function (event) {
    const btn = event.target.closest('.js-open-quick-category');
    if (!btn) return;
    event.preventDefault();
    const group = btn.closest('.input-group');
    window._emdadCategoryTarget = group ? group.querySelector('select') : null;
    const modalEl = document.getElementById('quickCategoryModal');
    if (!modalEl) return;
    const modal = (bootstrap.Modal.getInstance && bootstrap.Modal.getInstance(modalEl)) || new bootstrap.Modal(modalEl);
    modal.show();
    setTimeout(function () {
        modalEl.style.zIndex = 2070;
        const backs = document.querySelectorAll('.modal-backdrop');
        if (backs.length) backs[backs.length - 1].style.zIndex = 2065;
        const input = document.getElementById('qcName');
        if (input) input.focus();
    }, 50);
});

document.addEventListener('click', function (event) {
    if (event.target.id !== 'qcSave' && !event.target.closest('#qcSave')) return;
    const name = (document.getElementById('qcName') || {}).value;
    const modalEl = document.getElementById('quickCategoryModal');
    const url = modalEl && modalEl.dataset.url;
    const save = function () {
        if (!url) return;
        $.post(url, { name: name }).done(function (res) {
            window.appendCategoryOption(res.id, res.text);
            const instance = bootstrap.Modal.getInstance && bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
            if (document.getElementById('qcName')) document.getElementById('qcName').value = '';
            if (window.toastr) toastr.success(res.message);
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'تعذر الحفظ';
            if (Array.isArray(msg)) msg = msg[0];
            if (window.toastr) toastr.error(msg);
        });
    };
    if (window.emdadConfirm) {
        window.emdadConfirm({ title: 'تأكيد حفظ الفئة' }).then(function (r) {
            if (r.isConfirmed) save();
        });
    } else {
        save();
    }
});

console.log("app.js تم التحميل بنجاح...!");
console.log($.fn.dataTable.Buttons); // إذا null أو undefined → المشكلة في تحميل المكتبة

// ...........................

$(document).ready(function () {
    const originalSelect2 = $.fn.select2;
    $.fn.select2 = function (options) {
        if (typeof options === 'string') {
            return originalSelect2.apply(this, arguments);
        }
        const args = arguments;
        return this.each(function () {
            const $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            originalSelect2.apply($el, args.length ? args : [{}]);
        });
    };

    window.enhanceSelects = function (root) {
        const scope = root && root.jquery ? root : $(root || document);
        scope.find('select').addBack('select').each(function () {
            const $el = $(this);
            if ($el.hasClass('select2-hidden-accessible') || $el.is('[data-no-search]') || $el.hasClass('js-tom-select')) {
                return;
            }
            if ($el.closest('.dataTables_length, .select2-container, .swal2-container, .swal2-popup').length) {
                return;
            }
            const size = Number($el.attr('size') || 0);
            if (size > 1) {
                return;
            }

            const hasEmpty = $el.find('option[value=""]').length > 0;
            const styledWidth = ($el.attr('style') || '').indexOf('width') !== -1;
            originalSelect2.call($el, {
                width: styledWidth ? 'resolve' : '100%',
                dir: document.documentElement.getAttribute('dir') || 'rtl',
                minimumResultsForSearch: 0,
                allowClear: !$el.prop('required') && hasEmpty,
                placeholder: hasEmpty ? ($el.find('option[value=""]').first().text() || 'اختر') : undefined,
                dropdownParent: $el.closest('.modal').length ? $el.closest('.modal') : $(document.body),
                language: {
                    noResults: function () { return 'لا توجد نتائج'; },
                    searching: function () { return 'جاري البحث...'; }
                }
            });
        });
    };

    window.enhanceSelects(document);

    window.initTomSelects = function (root) {
        const scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('select.js-tom-select').forEach(function (el) {
            if (el.tomselect) {
                return;
            }
            new TomSelect(el, {
                plugins: ['remove_button'],
                persist: false,
                create: false,
                maxItems: el.hasAttribute('multiple') ? null : 1,
                placeholder: el.getAttribute('placeholder') || 'اختر...',
                render: {
                    no_results: function () {
                        return '<div class="no-results">لا توجد نتائج</div>';
                    }
                }
            });
        });
    };

    if (window.TomSelect) {
        window.initTomSelects(document);
    }

    const selectObserver = new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (!node || node.nodeType !== 1) return;
                if (node.matches && node.matches('select')) {
                    window.enhanceSelects(node.parentNode || node);
                } else if (node.querySelector && node.querySelector('select')) {
                    window.enhanceSelects(node);
                }
            });
        });
    });
    selectObserver.observe(document.body, { childList: true, subtree: true });

    $(document).on('select2:open', function () {
        setTimeout(() => {
            let searchField = document.querySelector('.select2-container--open .select2-search__field');
            if (searchField) {
                searchField.focus();
                if (!searchField.getAttribute('placeholder')) {
                    searchField.setAttribute('placeholder', 'بحث...');
                }
            }
        }, 50);
    });
});


// استعادة اللون المحفوظ عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function () {
    const savedColor = localStorage.getItem('background-color');
    if (savedColor) {
        document.body.style.backgroundColor = savedColor;
    }
});

// // حفظ اللون وتغييره عند النقر
// document.querySelectorAll('.color-point').forEach(function (item) {
//     item.addEventListener('click', function (event) {
//         event.preventDefault();
//         const color = this.getAttribute('data-color');
//         document.body.style.backgroundColor = color;
//         localStorage.setItem('background-color', color); // حفظ اللون
//     });
// });

function enhanceDtToolbar($wrapper) {
    if (!$wrapper || !$wrapper.length) return;

    $wrapper.find('.buttons-copy, .buttons-copyHtml5').remove();

    const $filter = $wrapper.find('.dataTables_filter').first();
    const $buttons = $wrapper.find('.dt-buttons').first();
    const $length = $wrapper.find('.dataTables_length').first();

    let $bar = $wrapper.children('.dt-toolbar').first();
    if (!$bar.length) {
        $bar = $wrapper.children('.top-bar').first();
    }
    if (!$bar.length) {
        $bar = $('<div class="dt-toolbar mb-3"></div>');
        $wrapper.prepend($bar);
    }
    $bar.addClass('dt-toolbar');

    if ($length.length && !$length.closest('.dt-toolbar-start').length) {
        $length.wrap('<div class="dt-toolbar-start"></div>');
    }
    if ($filter.length && !$filter.closest('.dt-toolbar-center').length) {
        $filter.wrap('<div class="dt-toolbar-center"></div>');
    }
    if ($buttons.length && !$buttons.closest('.dt-toolbar-end').length) {
        $buttons.wrap('<div class="dt-toolbar-end"></div>');
    }

    const $start = $wrapper.find('.dt-toolbar-start').first();
    const $center = $wrapper.find('.dt-toolbar-center').first();
    const $end = $wrapper.find('.dt-toolbar-end').first();
    if ($start.length) $bar.append($start);
    if ($center.length) $bar.append($center);
    if ($end.length) $bar.append($end);

    const $input = $filter.find('input');
    $input.attr('placeholder', 'ابحث في الجدول...');
    $filter.contents().filter(function () {
        return this.nodeType === 3;
    }).remove();
    if ($input.length && !$input.closest('.ims-search-box').length) {
        $input.wrap('<div class="ims-search-box"></div>');
        $input.before('<i class="fas fa-search" aria-hidden="true"></i>');
    }

    $wrapper.find('.buttons-excel').addClass('dt-btn-excel');
    $wrapper.find('.buttons-print').addClass('dt-btn-print');
    $wrapper.find('.dataTables_length select').addClass('form-select form-select-sm');
}

$(document).ready(function () {
    $(document).on('init.dt', function (e, settings) {
        enhanceDtToolbar($(settings.nTableWrapper));
    });

    // إعدادات عامة للـ DataTable
    const defaultSettings = {
        "pageLength": 50,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
        "language": {
            "lengthMenu": "عرض _MENU_ بالصفحة",
            "zeroRecords": "لا توجد سجلات متاحة",
            "info": "عرض _START_ إلى _END_ من أصل _TOTAL_ سجل",
            "infoEmpty": "لا توجد سجلات متاحة",
            "paginate": {
                "first": "الأولى",
                "last": "الأخيرة",
                "next": "التالية",
                "previous": "السابقة"
            },
            "search": "",
            "searchPlaceholder": "اكتب للبحث..."
        },
        "dom": '<"dt-toolbar mb-3"<"dt-toolbar-start"l><"dt-toolbar-center"f><"dt-toolbar-end"B>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        "buttons": []
    };

    $('.DataTable').each(function () {
        const table = $(this);
        const tableId = table.attr('id');

        // تخطي جدول الحضور وتقرير الحركات (يُهيأ من صفحته ببيانات جاهزة)
        if (tableId === 'attendanceTable' || tableId === 'stockMovementsTable') return;
        if ($.fn.DataTable.isDataTable(this)) return;

        // التحقق من وجود أزرار في آخر عمود
        let excludeLastCol = false;
        table.find('tbody tr').each(function () {
            const lastCell = $(this).find('td:last');
            if (lastCell.find('button, a, i, .btn, .fa, .fas, .far').length > 0) {
                excludeLastCol = true;
                return false;
            }
        });

        const exportColumns = excludeLastCol ? ':not(:last-child)' : ':visible';

        // تنسيق متقدم للأزرار (بدون PDF)
        let buttonsConfig = [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-sm dt-btn-excel',
                exportOptions: {
                    columns: exportColumns,
                    format: {
                        body: function (data, row, column, node) {
                            let tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;
                            tempDiv.querySelectorAll('.no-print').forEach(e => e.remove());
                            return tempDiv.textContent.trim();
                        }
                    }
                },
                title: function () {
                    return getTableTitle(table);
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> طباعة',
                className: 'btn btn-sm dt-btn-print',
                exportOptions: {
                    columns: exportColumns,
                    format: {
                        body: function (data, row, column, node) {
                            let tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;
                            tempDiv.querySelectorAll('.no-print').forEach(e => e.remove());
                            return tempDiv.textContent.trim();
                        }
                    }
                },
                title: function () {
                    return getTableTitle(table);
                },
                customize: function (win) {
                    customizePrint(win, table);
                }
            },
        ];

        if (table.hasClass('no-export')) {
            buttonsConfig = [];
        }

        // دمج الإعدادات
        const settings = $.extend(true, {}, defaultSettings, {
            "autoWidth": false,
            "buttons": buttonsConfig,
            "drawCallback": function (settings) {
                const api = this.api();
                const firstHeader = String($(api.table().header()).find('th:first').text() || '').trim();
                if (firstHeader === '#' || firstHeader === 'م') {
                    const startIndex = api.page.info().start;
                    api.rows({ page: 'current' }).nodes().each(function (node, index) {
                        $(node).find('td:first').html(startIndex + index + 1);
                    });
                }

                $(this).find('tbody tr').each(function (index) {
                    if (index % 2 === 0) {
                        $(this).addClass('even-row');
                    } else {
                        $(this).addClass('odd-row');
                    }
                });

                $(this).find('tbody td').css('text-align', 'center');
            },
            "initComplete": function (settings, json) {
                $(this).addClass('table-striped table-hover');
                enhanceDtToolbar($(this).closest('.dataTables_wrapper'));
            }
        });

        // تهيئة DataTable
        const dataTable = table.DataTable(settings);

        // تنسيق الجدول عند التحميل
        table.find('thead th').each(function () {
            $(this).css({
                'text-align': 'center',
                'vertical-align': 'middle',
                'font-weight': '800',
                'font-size': '15px',
                'padding': '12px 8px'
            });
        });

        table.find('tbody td').each(function () {
            $(this).css({
                'vertical-align': 'middle',
                'padding': '12px 10px',
                'font-size': '15px',
                'font-weight': '600'
            });
        });

    });

    // ============================================
    // دوال مساعدة
    // ============================================
    function getTableTitle(table) {
        let titleText = 'تقرير الجدول';
        const cardHeader = table.closest('.card').find('.card-header h1, .card-header h2, .card-header h3, .card-header h4, .card-header h5, .card-header h6');
        if (cardHeader.length) {
            titleText = cardHeader.first().text().trim();
        } else {
            let currentElement = table;
            let found = false;
            while (currentElement.length && currentElement[0] !== document.body && !found) {
                const heading = currentElement.prevAll('h1, h2, h3, h4, h5, h6').first();
                if (heading.length) {
                    titleText = heading.text().trim();
                    found = true;
                    break;
                }
                currentElement = currentElement.parent();
            }
            if (!found) {
                const pageHeadings = $('h1, h2, h3, h4').not('.modal h1, .modal h2, .modal h3, .modal h4').filter(function () {
                    return $(this).closest('.modal').length === 0;
                }).first();
                if (pageHeadings.length) {
                    titleText = pageHeadings.text().trim();
                }
            }
        }
        titleText = titleText.replace(/^\d+\s*[-.]?\s*/, '').trim();
        return titleText || 'تقرير الجدول';
    }

    // ============================================
    // 🎨 دالة الطباعة الاحترافية
    // ============================================
    function customizePrint(win, table) {
        const $body = $(win.document.body);
        const $table = $body.find('table');

        // ============================================
        // 1️⃣ تجهيز البيانات
        // ============================================
        const now = new Date();
        const formattedDate = now.toLocaleDateString('en-us', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        const formattedTime = now.toLocaleTimeString('en-us', {
            hour: '2-digit',
            minute: '2-digit'
        });
        const userName = typeof currentUserName !== 'undefined' ? currentUserName : 'مستخدم';
        const company = typeof companyName !== 'undefined' ? companyName : 'اسم الشركة';
        const logo = typeof logoUrl !== 'undefined' ? logoUrl : '';
        const titleText = getTableTitle(table);

        const columnCount = $table.find('thead th').length;
        const pageOrientation = columnCount > 6 ? 'landscape' : 'portrait';

        // ============================================
        // 2️⃣ تنظيف الصفحة
        // ============================================
        $body.find('.dt-print-title, .print-header, .print-footer, h1').remove();
        $body.css({
            'direction': 'rtl',
            'margin': '0',
            'padding': '0',
            'background': '#fff',
            'font-family': "'Cairo', 'Tajawal', 'Segoe UI', Tahoma, Arial, sans-serif"
        });

        // ============================================
        // 3️⃣ إضافة الخطوط والأيقونات
        // ============================================
        $(win.document.head).append(`
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        `);

        // ============================================
        // 4️⃣ CSS الاحترافي
        // ============================================
        const styles = `
            <style>
                /* ===== إعادة تعيين ===== */
                *, *::before, *::after {
                    box-sizing: border-box;
                    margin: 0;
                    padding: 0;
                }

                /* ===== إعدادات الطباعة ===== */
                @page {
                    size: ${pageOrientation};
                    margin: 12mm 10mm 18mm 10mm;
                    
                    @bottom-center {
                        content: "صفحة " counter(page) " من " counter(pages);
                        font-family: 'Tajawal', sans-serif;
                        font-size: 10px;
                        color: #6c757d;
                    }
                    @bottom-right {
                        content: "${company}";
                        font-family: 'Tajawal', sans-serif;
                        font-size: 9px;
                        color: #adb5bd;
                    }
                }

                /* ===== الجسم ===== */
                body {
                    font-family: 'Tajawal', 'Segoe UI', Tahoma, Arial, sans-serif;
                    direction: rtl;
                    color: #1e293b;
                    line-height: 1.6;
                    font-size: 12px;
                    background: #fff;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }

                /* ============================================
                   🎨 الرأس الاحترافي
                   ============================================ */
                .print-header {
                    position: relative;
                    margin-bottom: 18px;
                    padding: 18px 22px;
                    background: linear-gradient(135deg, #1a2140 0%, #2b3a66 70%, #3a2e14 140%);
                    color: white;
                    border-radius: 10px;
                    box-shadow: 0 4px 14px rgba(30, 58, 138, 0.25);
                    overflow: hidden;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                .print-header::before {
                    content: '';
                    position: absolute;
                    top: -50%;
                    left: -50%;
                    width: 200%;
                    height: 200%;
                    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
                    pointer-events: none;
                }

                .print-header::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    right: 0;
                    width: 180px;
                    height: 4px;
                    background: linear-gradient(90deg, #8b7014, #f0d39a, #c9a227);
                    border-top-right-radius: 10px;
                }

                .header-content {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                    position: relative;
                    z-index: 1;
                }

                .header-right {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    flex: 1;
                }

                .header-logo {
                    width: 96px;
                    height: 96px;
                    object-fit: contain;
                    background: white;
                    border-radius: 16px;
                    padding: 8px;
                    box-shadow: 0 3px 10px rgba(0,0,0,0.15);
                    flex-shrink: 0;
                }

                .header-company-info {
                    flex: 1;
                }

                .header-company-name {
                    font-size: 20px;
                    font-weight: 800;
                    margin-bottom: 4px;
                    letter-spacing: 0.5px;
                    text-shadow: 0 1px 3px rgba(0,0,0,0.15);
                }

                .header-subtitle {
                    font-size: 12px;
                    opacity: 0.92;
                    font-weight: 400;
                    letter-spacing: 0.3px;
                }

                .header-left {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                    align-items: flex-end;
                    flex-shrink: 0;
                }

                .header-meta-item {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    background: rgba(255, 255, 255, 0.15);
                    padding: 5px 12px;
                    border-radius: 20px;
                    font-size: 11px;
                    font-weight: 500;
                    backdrop-filter: blur(10px);
                    border: 1px solid rgba(255, 255, 255, 0.2);
                    -webkit-backdrop-filter: blur(10px);
                }

                .header-meta-item i {
                    font-size: 12px;
                    opacity: 0.9;
                }

                /* ============================================
                   📌 عنوان التقرير
                   ============================================ */
                .print-title-wrapper {
                    text-align: center;
                    margin: 18px 0 22px 0;
                    position: relative;
                }

                .print-title {
                    display: inline-block;
                    position: relative;
                    padding: 12px 45px;
                    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                    color: #1a2140;
                    font-size: 17px;
                    font-weight: 800;
                    border-radius: 8px;
                    border: 2px solid #1a2140;
                    box-shadow: 0 3px 10px rgba(30, 58, 138, 0.1);
                    letter-spacing: 0.5px;
                }

                .print-title::before,
                .print-title::after {
                    content: '';
                    position: absolute;
                    top: 50%;
                    width: 30px;
                    height: 3px;
                    background: #c9a227;
                    border-radius: 2px;
                    transform: translateY(-50%);
                }

                .print-title::before { right: -40px; }
                .print-title::after { left: -40px; }

                .print-title i {
                    color: #3b82f6;
                    margin-left: 8px;
                }

                /* ============================================
                   📊 الجدول الاحترافي
                   ============================================ */
                table.dataTable,
                table.display,
                table {
                    width: 100% !important;
                    border-collapse: collapse !important;
                    border-spacing: 0 !important;
                    background: white;
                    margin: 0 !important;
                    font-size: 11.5px !important;
                    font-family: Cairo, sans-serif !important;
                }

                thead {
                    display: table-header-group;
                }

                thead tr {
                    background: #1a2140 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                thead th {
                    background: #1a2140 !important;
                    color: #f0d39a !important;
                    font-weight: 800 !important;
                    font-size: 12px !important;
                    padding: 8px 6px !important;
                    text-align: center !important;
                    vertical-align: middle !important;
                    border: 1px solid #cfc19a !important;
                    letter-spacing: 0.2px;
                }

                tbody td {
                    padding: 7px 6px !important;
                    text-align: center !important;
                    vertical-align: middle !important;
                    font-size: 11.5px !important;
                    color: #1a2140 !important;
                    border: 1px solid #cfc19a !important;
                    background: #ffffff;
                    font-weight: 600;
                }

                tbody tr:nth-child(even) td {
                    background: #fbf8ef !important;
                }

                tfoot td {
                    background: #fff8e8 !important;
                    font-weight: 800 !important;
                    border: 1px solid #cfc19a !important;
                }

                tbody td.num-cell {
                    font-weight: 600;
                    color: #1e3a8a;
                    font-family: 'Tajawal', monospace;
                }

                /* ============================================
                   🏷️ الشارات (Badges)
                   ============================================ */
                .badge-status {
                    display: inline-block;
                    padding: 4px 12px;
                    border-radius: 20px;
                    font-size: 10.5px;
                    font-weight: 700;
                    letter-spacing: 0.3px;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                .badge-success {
                    background: #dcfce7;
                    color: #166534;
                    border: 1px solid #86efac;
                }

                .badge-danger {
                    background: #fee2e2;
                    color: #991b1b;
                    border: 1px solid #fca5a5;
                }

                .badge-warning {
                    background: #fef3c7;
                    color: #92400e;
                    border: 1px solid #fcd34d;
                }

                .badge-info {
                    background: #dbeafe;
                    color: #1e40af;
                    border: 1px solid #93c5fd;
                }

                /* ============================================
                   🦶 الفوتر الاحترافي
                   ============================================ */
                .print-footer {
                    margin-top: 25px;
                    padding: 15px 20px;
                    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                    border-radius: 10px;
                    border-top: 3px solid #c9a227;
                    text-align: center;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                .footer-main {
                    font-size: 11px;
                    color: #475569;
                    margin-bottom: 6px;
                    font-weight: 500;
                }

                .footer-main strong {
                    color: #1a2140;
                    font-weight: 700;
                }

                .footer-divider {
                    height: 1px;
                    background: linear-gradient(90deg, transparent, #cbd5e1, transparent);
                    margin: 8px auto;
                    width: 60%;
                }

                .footer-meta {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    gap: 25px;
                    font-size: 10px;
                    color: #64748b;
                    flex-wrap: wrap;
                }

                .footer-meta-item {
                    display: flex;
                    align-items: center;
                    gap: 5px;
                }

                .footer-meta-item i {
                    color: #3b82f6;
                    font-size: 11px;
                }

                /* ============================================
                   ⚙️ إخفاء عناصر لا نحتاجها
                   ============================================ */
                .no-print,
                .dataTables_wrapper .dataTables_filter,
                .dataTables_wrapper .dataTables_length,
                .dataTables_wrapper .dataTables_paginate,
                .dataTables_wrapper .dataTables_info,
                .dt-buttons {
                    display: none !important;
                }

                caption, title {
                    display: none !important;
                }

                /* ============================================
                   🖨️ قواعد الطباعة
                   ============================================ */
                @media print {
                    body {
                        margin: 0 !important;
                        padding: 0 !important;
                    }

                    .print-header {
                        page-break-after: avoid;
                    }

                    thead {
                        display: table-header-group;
                    }

                    tfoot {
                        display: table-footer-group;
                    }

                    tr {
                        page-break-inside: avoid;
                        page-break-after: auto;
                    }

                    tbody tr:nth-child(even) td {
                        background: #fbf8ef !important;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                }
            </style>
        `;

        // ============================================
        // 5️⃣ الرأس (Header) الاحترافي
        // ============================================
        const header = `
            <div class="print-header">
                <div class="header-content">
                    <div class="header-right">
                        ${logo ? `<img src="${logo}" class="header-logo" alt="الشعار" onerror="this.style.display='none'">` : ''}
                        <div class="header-company-info">
                            <div class="header-company-name">${company}</div>
                            <div class="header-subtitle">
                                <i class="fas fa-feather-pointed"></i>
                                ${(typeof companyTagline !== 'undefined' && companyTagline) ? companyTagline : 'شركة الإمداد المستمر للتجهيزات العامة'}
                            </div>
                        </div>
                    </div>
                    <div class="header-left">
                        <div class="header-meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            <span>${formattedDate}</span>
                        </div>
                        <div class="header-meta-item">
                            <i class="fas fa-clock"></i>
                            <span>${formattedTime}</span>
                        </div>
                        <div class="header-meta-item">
                            <i class="fas fa-user-circle"></i>
                            <span>${userName}</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // ============================================
        // 6️⃣ عنوان التقرير
        // ============================================
        const titleBlock = `
            <div class="print-title-wrapper">
                <div class="print-title">
                    <i class="fas fa-file-alt"></i>
                    ${titleText}
                </div>
            </div>
        `;

        // ============================================
        // 7️⃣ الفوتر (Footer) الاحترافي
        // ============================================
        const footer = `
            <div class="print-footer">
                <div class="footer-main">
                    <strong>${company}</strong> - تم إنشاء هذا التقرير بواسطة منظومة إمداد
                </div>
                <div class="footer-divider"></div>
                <div class="footer-meta">
                    <div class="footer-meta-item">
                        <i class="fas fa-calendar-check"></i>
                        <span>تاريخ الطباعة: ${formattedDate}</span>
                    </div>
                    <div class="footer-meta-item">
                        <i class="fas fa-user-tie"></i>
                        <span>بواسطة: ${userName}</span>
                    </div>
                    <div class="footer-meta-item">
                        <i class="fas fa-shield-alt"></i>
                        <span>© ${now.getFullYear()} جميع الحقوق محفوظة</span>
                    </div>
                </div>
            </div>
        `;

        // ============================================
        // 8️⃣ تطبيق التنسيقات
        // ============================================
        $(win.document.head).append(styles);
        $body.prepend(header + titleBlock);
        $body.append(footer);

        // ============================================
        // 9️⃣ إعادة ترقيم الصفوف
        // ============================================
        $table.find('tbody tr').each(function (index) {
            $(this).find('td:first').html(index + 1);
        });

        // ============================================
        // 🔟 تنسيق الخلايا الرقمية
        // ============================================
        $table.find('tbody td').each(function () {
            const text = $(this).text().trim();
            if (!isNaN(text) && text !== '' && text.length > 0 && !text.includes('EMP-')) {
                $(this).addClass('num-cell');
            }
        });

        // ============================================
        // 1️⃣1️⃣ إضافة الشارات للكلمات المفتاحية
        // ============================================
        $table.find('tbody td').each(function () {
            const text = $(this).text().trim().toLowerCase();
            const statusColors = {
                'نشط': 'badge-success',
                'مفعل': 'badge-success',
                'موافق': 'badge-success',
                'مكتمل': 'badge-success',
                'غير نشط': 'badge-danger',
                'معطل': 'badge-danger',
                'مرفوض': 'badge-danger',
                'قيد الانتظار': 'badge-warning',
                'معلق': 'badge-warning',
                'جديد': 'badge-info',
                'vip': 'badge-warning',
                'عادي': 'badge-info',
                'مُستثنى': 'badge-danger'
            };

            for (const [key, value] of Object.entries(statusColors)) {
                if (text === key) {
                    const originalText = $(this).text().trim();
                    $(this).html(`<span class="badge-status ${value}">${originalText}</span>`);
                    break;
                }
            }
        });
    }

    // ============================================
    // CSS إضافي للجدول على الشاشة
    // ============================================
    const additionalStyles = `
        <style>
            .DataTable {
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            }
            
            .DataTable thead th {
                background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
                color: white;
                font-weight: 600;
                text-align: center;
                padding: 12px 8px;
                border: none;
                font-size: 14px;
            }
            
            .DataTable tbody td {
                padding: 10px 8px;
                vertical-align: middle;
                font-size: 13px;
                border-color: #e9ecef;
            }
            
            .DataTable tbody tr:hover {
                background-color: #f1f3f5 !important;
                transition: background-color 0.3s ease;
            }
            
            .DataTable .even-row {
                background-color: #ffffff;
            }
            
            .DataTable .odd-row {
                background-color: #f8f9fa;
            }
            
            .dataTables_wrapper .top-bar,
            .dataTables_wrapper .dt-toolbar {
                padding: 12px 16px;
                background: white;
                border-radius: 12px;
                display: grid !important;
                grid-template-columns: minmax(140px, 1fr) minmax(220px, 2fr) minmax(180px, 1fr);
                align-items: center !important;
                gap: 12px !important;
                margin: 0 4px 8px;
            }
            .dt-toolbar-start { justify-self: start; }
            .dt-toolbar-center { justify-self: center; width: 100%; display: flex; justify-content: center; }
            .dt-toolbar-end { justify-self: end; }
            
            .dataTables_wrapper .bottom-bar {
                padding: 10px 16px;
                background: white;
                border-radius: 12px;
                margin: 0 4px 8px;
            }
            
            /* تنسيق عرض الصفحة - يسار */
            .dataTables_length {
                display: flex !important;
                align-items: center !important;
                gap: 6px !important;
                flex-shrink: 0 !important;
            }
            
            .dataTables_length select {
                width: 70px !important;
                text-align: center !important;
                text-align-last: center !important;
                border-radius: 20px !important;
                padding: 4px 18px 4px 10px !important;
                border: 2px solid #e9ecef !important;
                transition: all 0.3s ease !important;
                font-size: 13px !important;
                font-weight: 500 !important;
                cursor: pointer !important;
                appearance: none !important;
                -webkit-appearance: none !important;
                -moz-appearance: none !important;
                background: white !important;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='5'%3E%3Cpath d='M0 0l4 5 4-5z' fill='%236c757d'/%3E%3C/svg%3E") !important;
                background-repeat: no-repeat !important;
                background-position: left 10px center !important;
                padding-left: 28px !important;
            }
            
            .dataTables_length select:focus {
                border-color: #2c3e50 !important;
                box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.1) !important;
            }
            
            .dataTables_length select option {
                text-align: center !important;
            }
            
            .dataTables_filter {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                margin: 0 !important;
                float: none !important;
                width: auto !important;
            }
            .ims-search-box {
                position: relative;
                width: min(420px, 100%);
            }
            .ims-search-box i {
                position: absolute;
                right: 16px;
                top: 50%;
                transform: translateY(-50%);
                color: #d4a856;
                pointer-events: none;
            }
            .dataTables_filter input,
            .ims-search-box input {
                width: 100% !important;
                height: 42px !important;
                text-align: center !important;
                border-radius: 999px !important;
                padding: 8px 44px !important;
                border: 2px solid #d4a856 !important;
                background: #fffdf6 !important;
                color: #1a2029 !important;
                font-weight: 700 !important;
                font-size: 14px !important;
                margin: 0 !important;
                box-shadow: 0 6px 16px rgba(212, 168, 86, .16) !important;
                transition: all 0.2s ease !important;
            }
            .dataTables_filter input:focus,
            .ims-search-box input:focus {
                border-color: #1a2029 !important;
                box-shadow: 0 0 0 4px rgba(212, 168, 86, .28) !important;
                outline: none !important;
            }
            .buttons-copy,
            .buttons-copyHtml5 { display: none !important; }
            .dt-buttons {
                display: flex !important;
                align-items: center !important;
                gap: 8px !important;
                flex-shrink: 0 !important;
                margin: 0 !important;
            }
            .dt-buttons .btn {
                border-radius: 999px !important;
                padding: 8px 18px !important;
                font-size: 13px !important;
                font-weight: 800 !important;
                margin: 0 !important;
                transition: all 0.2s ease !important;
                white-space: nowrap !important;
            }
            .dt-btn-excel,
            .buttons-excel {
                background: linear-gradient(135deg, #1e7e34, #28a745) !important;
                color: #fff !important;
                border: 0 !important;
                box-shadow: 0 6px 14px rgba(40, 167, 69, .28) !important;
            }
            .dt-btn-print,
            .buttons-print {
                background: #1a2029 !important;
                color: #f0d39a !important;
                border: 1px solid #d4a856 !important;
                box-shadow: 0 6px 14px rgba(26, 32, 41, .22) !important;
            }
            .dt-buttons .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 16px rgba(0,0,0,0.18);
            }
            
            .dataTables_paginate .paginate_button {
                border-radius: 20px !important;
                padding: 6px 14px !important;
                margin: 0 2px !important;
                border: 1px solid #dee2e6 !important;
                background: white !important;
                color: #2c3e50 !important;
                transition: all 0.3s ease !important;
            }
            
            .dataTables_paginate .paginate_button:hover {
                background: #2c3e50 !important;
                color: white !important;
                border-color: #2c3e50 !important;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
            }
            
            .dataTables_paginate .paginate_button.current {
                background: #2c3e50 !important;
                color: white !important;
                border-color: #2c3e50 !important;
            }
            
            .dataTables_info {
                text-align: center !important;
                font-size: 13px !important;
                color: #6c757d !important;
                padding: 8px 0 !important;
            }
            
            @media (max-width: 992px) {
                .dataTables_wrapper .top-bar,
                .dataTables_wrapper .dt-toolbar {
                    grid-template-columns: 1fr !important;
                    justify-items: center !important;
                }
                .dt-toolbar-start,
                .dt-toolbar-center,
                .dt-toolbar-end {
                    justify-self: center !important;
                    width: 100%;
                    display: flex;
                    justify-content: center;
                }
                .ims-search-box { width: min(420px, 100%); }
            }
        </style>
    `;

    $('head').append(additionalStyles);

    $('.dataTables_wrapper').each(function () {
        enhanceDtToolbar($(this));
    });
});


document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.delete-category').forEach(button => {
        button.addEventListener('click', function () {
            let categoryId = this.getAttribute('data-id');

            Swal.fire({
                title: "هل أنت متأكد من الحذف؟",
                text: "لن يمكنك التراجع عن هذا!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "نعم، احذف!",
                cancelButtonText: "إلغاء"
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = document.createElement('form');
                    form.method = "POST";
                    form.action = `/categories/${categoryId}`;
                    form.innerHTML = `
                            @csrf
                            @method('DELETE')
                        `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
});


$(document).ready(function () {
    // منع الـ double submit لكل الـ forms اللي فيها class معين
window.emdadSupplierDup = {
    timer: null,
    url: function (root) {
        var grid = (root && root.querySelector) ? root.querySelector('[data-supplier-dup-url]') : null;
        if (!grid) grid = document.querySelector('[data-supplier-dup-url]');
        return grid ? grid.getAttribute('data-supplier-dup-url') : '';
    },
    ignoreOf: function (root) {
        var form = root && root.closest ? root.closest('form') : null;
        var field = (form || document).querySelector('#sfIgnore');
        return field ? field.value : '';
    },
    paint: function (root, payload) {
        if (!root) return;
        ['phone', 'account'].forEach(function (field) {
            var input = root.querySelector('.js-supplier-dup[data-dup-field="' + field + '"]');
            var hint = root.querySelector('.js-supplier-dup-hint[data-for="' + field + '"]');
            var owner = payload && payload[field];
            if (hint) {
                if (owner && owner.message) {
                    hint.textContent = owner.message;
                    hint.classList.remove('d-none');
                } else {
                    hint.textContent = '';
                    hint.classList.add('d-none');
                }
            }
            if (input) {
                input.classList.toggle('border-warning', !!(owner && owner.message));
            }
        });
    },
    check: function (root) {
        var url = this.url(root);
        if (!url || !window.jQuery) return $.Deferred().resolve({ messages: [] }).promise();
        var phone = root.querySelector('.js-supplier-dup[data-dup-field="phone"]');
        var account = root.querySelector('.js-supplier-dup[data-dup-field="account"]');
        return $.getJSON(url, {
            phone: phone ? phone.value : '',
            account_number: account ? account.value : '',
            ignore: this.ignoreOf(root)
        }).then(function (res) {
            return res;
        }, function () {
            return { messages: [] };
        });
    },
    confirmText: function (messages) {
        var base = 'يرجى مراجعة البيانات ثم تأكيد الحفظ.';
        if (!messages || !messages.length) return base;
        return base + '<br><br><strong>' + messages.join('<br>') + '</strong><br>يمكنك المتابعة إذا كان التكرار مقصوداً.';
    }
};

document.addEventListener('input', function (event) {
    var input = event.target.closest('.js-supplier-dup');
    if (!input) return;
    var root = input.closest('.sf-grid') || input.closest('.modal') || document;
    clearTimeout(window.emdadSupplierDup.timer);
    window.emdadSupplierDup.timer = setTimeout(function () {
        window.emdadSupplierDup.check(root).done(function (res) {
            window.emdadSupplierDup.paint(root, res);
        });
    }, 350);
});

document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-supplier-dup-form')) return;
    if (form.dataset.emdadConfirmed === '1') return;
    event.preventDefault();
    var root = form.querySelector('.sf-grid') || form;
    window.emdadSupplierDup.check(root).always(function (res) {
        var messages = (res && res.messages) || [];
        window.emdadSupplierDup.paint(root, res || {});
        var go = function () {
            form.dataset.emdadConfirmed = '1';
            HTMLFormElement.prototype.submit.call(form);
        };
        if (window.emdadConfirm) {
            window.emdadConfirm({
                title: messages.length ? 'تنبيه: رقم مسجل مسبقاً' : 'تأكيد حفظ المورد',
                text: window.emdadSupplierDup.confirmText(messages)
            }).then(function (r) {
                if (r.isConfirmed) go();
            });
        } else if (!messages.length || window.confirm(messages.join('\n'))) {
            go();
        }
    });
}, true);

    $('.form-prevent-double-submit').on('submit', function (e) {
        var $form = $(this);
        var $submitButton = $form.find('.submit-button');

        // لو الزر معطل، امنع الإرسال
        if ($submitButton.prop('disabled')) {
            e.preventDefault();
            return;
        }

        // عطل الزر وغير النص
        $submitButton.prop('disabled', true);
        var originalText = $submitButton.text();
        $submitButton.text('جاري الحفظ...');

        // أضف debounce (تأخير 300ms)
        setTimeout(function () {
            // لو حصل خطأ في الـ AJAX، رجع الزر
            $form.on('ajaxError', function () {
                $submitButton.prop('disabled', false);
                $submitButton.text(originalText);
            });
        }, 300);
    });
});