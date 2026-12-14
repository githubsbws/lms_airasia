{{-- TR-01, TR-04 JavaScript ของหน้ารายการ — ห้ามใส่ไวยากรณ์ Blade ในบล็อก <script> (ข้อความอยู่ใน data-msg-* ของ <dialog>) --}}
<script>
(function () {
    'use strict';

    // TR-01 เปลี่ยนจำนวนแถวแล้วค้นทันที (กลับไปหน้า 1)
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    // TR-04 หน้าต่างรายละเอียด — เบราว์เซอร์ที่ไม่รองรับ <dialog> จะเปิดเป็นหน้าเต็มตามลิงก์ปกติ
    var dialog = document.getElementById('tracking-dialog');

    if (!dialog || typeof dialog.showModal !== 'function' || typeof window.fetch !== 'function') {
        return;
    }

    var body = dialog.querySelector('[data-tracking-body]');
    var subtitle = dialog.querySelector('[data-tracking-subtitle]');
    var newTab = dialog.querySelector('[data-tracking-newtab]');
    var controller = null;
    var trigger = null;
    var requestNo = 0;

    function msg(name) {
        return dialog.getAttribute('data-msg-' + name) || '';
    }

    function notice(kind, text, url) {
        body.textContent = '';

        var box = document.createElement('div');
        box.className = 'alert mb-0 alert-' + kind;
        box.setAttribute('role', kind === 'danger' ? 'alert' : 'status');

        if (kind === 'light') {
            var spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('aria-hidden', 'true');
            box.appendChild(spinner);
        }

        box.appendChild(document.createTextNode(text));

        if (url) {
            var link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'alert-link ms-2';
            link.textContent = msg('open-tab');
            box.appendChild(link);
        }

        body.appendChild(box);
    }

    function failure(status, url) {
        if (status === 401 || status === 419 || status === 'redirect') {
            notice('warning', msg('session'));
        } else if (status === 404) {
            notice('warning', msg('not-found'));
        } else if (status) {
            notice('danger', msg('error').replace('{status}', status), url);
        } else {
            notice('danger', msg('network'), url);
        }
    }

    function load(url) {
        if (controller) {
            controller.abort();
        }

        controller = typeof AbortController === 'function' ? new AbortController() : null;
        var mine = ++requestNo;

        notice('light', msg('loading'));
        body.setAttribute('aria-busy', 'true');

        fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'partial=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            credentials: 'same-origin',
            cache: 'no-store',
            signal: controller ? controller.signal : undefined
        }).then(function (response) {
            // route นี้ไม่เคย redirect — ถ้าโดน redirect แปลว่าหมดเวลาใช้งาน (ถูกส่งไปหน้า login)
            if (response.redirected) {
                throw { status: 'redirect' };
            }

            if (!response.ok) {
                throw { status: response.status };
            }

            return response.text();
        }).then(function (html) {
            if (mine !== requestNo) {
                return;
            }

            body.innerHTML = html;
            body.removeAttribute('aria-busy');
            body.scrollTop = 0;
        }).catch(function (error) {
            if (mine !== requestNo || (error && error.name === 'AbortError')) {
                return;
            }

            body.removeAttribute('aria-busy');
            failure(error && error.status, url);
        });
    }

    function open(link) {
        var url = link.getAttribute('href');

        trigger = link;
        subtitle.textContent = link.getAttribute('data-title') || '';
        newTab.setAttribute('href', url);

        if (!dialog.open) {
            dialog.showModal();
        }

        load(url);
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[data-tracking-detail]') : null;

        // Ctrl / Cmd / Shift + คลิก หรือคลิกกลาง = เปิดหน้าเต็มในแท็บใหม่ตามปกติ
        if (!link || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        open(link);
    });

    dialog.addEventListener('click', function (event) {
        if (event.target.closest('[data-tracking-close]')) {
            dialog.close();
            return;
        }

        // คลิกพื้นหลังนอกกรอบหน้าต่าง
        if (event.target === dialog) {
            var box = dialog.getBoundingClientRect();
            var outside = event.clientX < box.left || event.clientX > box.right
                || event.clientY < box.top || event.clientY > box.bottom;

            if (outside) {
                dialog.close();
            }
        }
    });

    dialog.addEventListener('close', function () {
        requestNo++;

        if (controller) {
            controller.abort();
            controller = null;
        }

        body.textContent = '';
        body.removeAttribute('aria-busy');

        if (trigger && typeof trigger.focus === 'function') {
            trigger.focus();
        }

        trigger = null;
    });
})();
</script>
