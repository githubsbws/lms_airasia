{{--
    RS-01 / RS-03: ช่องเลือกรายวิชา / schedule (Tom Select 2.4.3 จาก CDN — โหลดไม่ได้จะเป็น select ปกติ)
    และ data-autosubmit (เลือกแล้วค้นทันที)

    data-reset-clears="ชื่อช่อง,..."  เปลี่ยนค่าช่องนี้แล้ว ล้างช่องที่ระบุก่อนส่ง (เช่น เปลี่ยนรายวิชา → ล้าง schedule)
--}}
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script>
        (function () {
            function submitFrom(el) {
                var form = el.form || (el.getAttribute('form') && document.getElementById(el.getAttribute('form')));
                if (!form) return;

                (el.dataset.resetClears || '').split(',').forEach(function (name) {
                    name = name.trim();
                    if (!name) return;
                    form.querySelectorAll('[name="' + name + '"]').forEach(function (field) { field.disabled = true; });
                });

                // ค้นใหม่ → เริ่มหน้า 1 เสมอ (ตัด page ออก)
                form.querySelectorAll('[name="page"]').forEach(function (field) { field.disabled = true; });

                if (typeof form.requestSubmit === 'function') form.requestSubmit();
                else form.submit();
            }

            document.querySelectorAll('select[data-tom-select]').forEach(function (el) {
                if (!window.TomSelect) return;

                new TomSelect(el, {
                    maxOptions: null,
                    allowEmptyOption: true,
                    searchField: ['text'],
                    onChange: function () {
                        if (el.hasAttribute('data-autosubmit')) submitFrom(el);
                    },
                });
                el.dataset.tomReady = '1';
            });

            document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
                if (el.dataset.tomReady === '1') return; // Tom Select ส่งเองใน onChange
                el.addEventListener('change', function () { submitFrom(el); });
            });
        })();
    </script>
@endpush
