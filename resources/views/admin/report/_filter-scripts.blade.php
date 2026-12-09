{{-- RP-01 Tom Select + เลือกหลักสูตรแล้วค้นทันที (ล้าง schedule / บทเรียน / แสดงผู้เรียน ให้กลับเป็นค่าเริ่มต้นของหลักสูตรใหม่) + ส่งเฉพาะช่องที่กรอก — ไม่ใช้ jQuery --}}
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var noResults = @json(__('admin/report.filters.no_results'));

    function initSelects() {
        if (typeof window.TomSelect === 'undefined') {
            return; // CDN โหลดไม่ได้ → ใช้ select ปกติ (ยังเลือก / ค้นได้)
        }
        document.querySelectorAll('select[data-report-select]').forEach(function (el) {
            if (el.tomselect) {
                return;
            }
            new TomSelect(el, {
                plugins: el.multiple ? ['remove_button'] : [],
                maxOptions: null,
                searchField: ['text', 'course'],   // บทเรียน: ค้นด้วยชื่อหลักสูตรได้ (data-course)
                allowEmptyOption: !el.multiple,
                placeholder: el.dataset.placeholder || '',
                hidePlaceholder: true,
                render: {
                    no_results: function () {
                        var div = document.createElement('div');
                        div.className = 'no-results';
                        div.textContent = noResults;
                        return div;
                    }
                }
            });
        });
    }

    function clearField(form, name) {
        var field = form.elements[name];
        if (!field) {
            return;
        }
        if (field.tomselect) {
            field.tomselect.clear(true);
        }
        if (field.options && field.multiple) {
            Array.prototype.forEach.call(field.options, function (o) { o.selected = false; });
        } else if (field.options) {
            field.selectedIndex = -1;   // select เดี่ยว: ไม่ส่งค่า → ใช้ค่าเริ่มต้นของหน้า
        } else {
            field.value = '';
        }
    }

    // TomSelect โหลดแบบ defer — รอให้พร้อมก่อน
    if (typeof window.TomSelect !== 'undefined') {
        initSelects();
    } else {
        window.addEventListener('load', initSelects);
    }

    document.querySelectorAll('form[data-report-form]').forEach(function (form) {
        // เลือกหลักสูตรแล้วค้นทันที — ล้าง schedule / บทเรียนของหลักสูตรเดิม
        form.querySelectorAll('[data-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () {
                (el.dataset.clears || '').split(' ').forEach(function (name) {
                    if (name) {
                        clearField(form, name);
                    }
                });
                if (form.dataset.reportSubmitting) {
                    return;
                }
                if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });

        // ไม่ส่งช่องว่าง (URL สั้น อ่านง่าย) + กันส่งซ้ำ (กด Enter ใน Tom Select = ส่งฟอร์ม + เลือกหลักสูตรแล้วส่งอีกรอบ)
        form.addEventListener('submit', function (e) {
            if (form.dataset.reportSubmitting) {
                e.preventDefault();
                return;
            }
            form.dataset.reportSubmitting = '1';
            Array.prototype.forEach.call(form.elements, function (el) {
                if (!el.name || el.disabled || el.type === 'submit' || el.type === 'button') {
                    return;
                }
                var empty = el.multiple
                    ? !Array.prototype.some.call(el.options, function (o) { return o.selected; })
                    : el.value === '';
                if (empty) {
                    el.disabled = true;
                    el.dataset.reportDisabled = '1';
                }
            });
        });
    });

    // กลับมาหน้านี้ด้วยปุ่ม Back → เปิดช่องที่ปิดไว้ตอนส่งฟอร์ม
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-report-disabled]').forEach(function (el) {
            el.disabled = false;
            delete el.dataset.reportDisabled;
        });
        document.querySelectorAll('form[data-report-submitting]').forEach(function (form) {
            delete form.dataset.reportSubmitting;
        });
    });

    // เปลี่ยนจำนวนแถวต่อหน้าแล้วโหลดใหม่
    document.querySelectorAll('[data-submit-on-change]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // ปิดเมนูไฟล์ PDF เมื่อคลิกที่อื่น
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details.report-parts[open]').forEach(function (d) {
            if (!d.contains(e.target)) {
                d.removeAttribute('open');
            }
        });
    });
});
</script>
