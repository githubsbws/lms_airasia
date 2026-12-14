{{--
    JS ของโมดูล (ไม่ใช้ jQuery / Bootstrap JS)
    - form[data-confirm]  : ถามยืนยันก่อนส่ง (อนุมัติ / ลบ) และกันกดซ้ำ
    - select[data-autosubmit] : เปลี่ยนค่าแล้วส่งฟอร์มค้นหาทันที (กลับไปหน้า 1)
    - select[data-searchable] : Tom Select จาก CDN (โหลดไม่ได้ = select ปกติ ยังใช้ได้)
    ข้อความทั้งหมดมาจาก attribute ที่ Blade escape แล้ว — ห้ามใส่ไวยากรณ์ Blade ในบล็อก <script>
--}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js" defer></script>
<script>
(function () {
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }
        if (form.dataset.submitted === '1') {
            event.preventDefault();
            return;
        }
        form.dataset.submitted = '1';
        form.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = true; });
    });

    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) select.form.requestSubmit ? select.form.requestSubmit() : select.form.submit();
        });
    });

    window.addEventListener('load', function () {
        if (typeof window.TomSelect !== 'function') return;
        document.querySelectorAll('select[data-searchable]').forEach(function (select) {
            new window.TomSelect(select, {
                allowEmptyOption: true,
                maxOptions: null,
                render: {
                    no_results: function (data, escape) { return '<div class="no-results">' + escape(select.dataset.noResults || '') + '</div>'; }
                }
            });
        });
    });
})();
</script>
