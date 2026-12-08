<script>
/*
 * RS-06…RS-11: หน้าต่าง Reset รายคน — ไม่ใช้ jQuery / Bootstrap JS
 *
 *  - [data-reset-open]          ปุ่มเปิดหน้าต่าง (data-url = เนื้อหา HTML, data-title = หัวหน้าต่าง)
 *  - form[data-reset-form]      ฟอร์มในเนื้อหา → ส่งด้วย fetch (Accept: JSON) สำเร็จแล้วรีโหลดหน้า
 *  - input[data-reset-item]     ช่องติ๊กรายการที่จะ Reset (data-group = กลุ่มรายวิชา)
 *  - [data-check-all]           เลือกทั้งหมด, [data-check-group] เลือกทั้งรายวิชา
 *  - [data-reset-errors]        กล่อง error รวม, [data-error-for="ชื่อช่อง"] ข้อความใต้ช่อง
 *  - [data-selected-count]      ข้อความ "เลือกแล้ว N รายการ" (data-template มี :count)
 *  - [data-reset-close]         ปุ่มปิด
 *
 * ไฟล์นี้ห้ามมีไวยากรณ์ Blade — ข้อความภาษาอยู่ที่ data-msg-* ของ <dialog id="reset-dialog">
 */
(function () {
    var dialog = document.getElementById('reset-dialog');
    if (!dialog || dialog.dataset.ready === '1') return;
    dialog.dataset.ready = '1';

    var body = dialog.querySelector('[data-reset-body]');
    var titleEl = dialog.querySelector('[data-reset-title]');
    var loading = document.getElementById('reset-loading');
    var meta = document.querySelector('meta[name="csrf-token"]');
    var csrf = meta ? meta.getAttribute('content') : '';
    var requestNo = 0;
    var pressedOnBackdrop = false;

    function msg(name) {
        return dialog.dataset['msg' + name] || '';
    }

    function toArray(list) {
        return Array.prototype.slice.call(list);
    }

    // ------------------------------------------------------------ เปิด / ปิด

    function open(title, url) {
        var token = ++requestNo;

        titleEl.textContent = title || '';
        body.innerHTML = '';
        if (loading) body.appendChild(loading.content.cloneNode(true));
        if (!dialog.open) dialog.showModal();

        fetch(url, {
            headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (res) {
                if (!res.ok) {
                    var error = new Error('HTTP ' + res.status);
                    error.status = res.status;
                    throw error;
                }
                return res.text();
            })
            .then(function (html) {
                if (token !== requestNo) return;
                body.innerHTML = html;
                initForm(body.querySelector('form[data-reset-form]'));
            })
            .catch(function (error) {
                if (token !== requestNo) return;
                var status = error && error.status;
                if (status === 401 || status === 419) {
                    showLoadError(msg('SessionExpired'));
                    return;
                }
                // บอกสาเหตุให้เห็น: HTTP 404 / 403 / 500 … หรือเชื่อมต่อไม่ได้ (network / CORS) + ลิงก์เปิดดู error เต็ม
                showLoadError(msg('LoadError') + ' (' + (status ? 'HTTP ' + status : msg('Network')) + ')', url);
            });
    }

    function close() {
        requestNo++;
        if (dialog.open) dialog.close();
    }

    function showLoadError(text, url) {
        body.innerHTML = '';

        var main = document.createElement('div');
        main.className = 'modal-body';
        var alert = document.createElement('div');
        alert.className = 'alert alert-danger mb-0';
        alert.setAttribute('role', 'alert');
        alert.textContent = text;
        if (url) {
            var link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'd-block mt-2 small';
            link.setAttribute('data-reset-error-link', '');
            link.textContent = msg('OpenTab');
            alert.appendChild(link);
        }
        main.appendChild(alert);

        var footer = document.createElement('div');
        footer.className = 'modal-footer';
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary';
        button.setAttribute('data-reset-close', '');
        button.textContent = msg('Close');
        footer.appendChild(button);

        body.appendChild(main);
        body.appendChild(footer);
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-reset-open]');
        if (opener && !opener.disabled) {
            event.preventDefault();
            open(opener.getAttribute('data-title'), opener.getAttribute('data-url'));
            return;
        }

        if (event.target.closest('#reset-dialog [data-reset-close]')) {
            event.preventDefault();
            close();
        }
    });

    // คลิกพื้นหลังมืด (นอกกล่อง) = ปิด — ต้องกดและปล่อยบนพื้นหลังทั้งคู่ กันปิดตอนลากเลือกข้อความ
    dialog.addEventListener('mousedown', function (event) {
        pressedOnBackdrop = event.target === dialog;
    });
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog && pressedOnBackdrop) close();
        pressedOnBackdrop = false;
    });
    dialog.addEventListener('close', function () {
        requestNo++;
        body.innerHTML = '';
    });

    // ------------------------------------------------------------ ฟอร์ม

    function initForm(form) {
        if (!form) return;

        var all = form.querySelector('[data-check-all]');
        var counter = form.querySelector('[data-selected-count]');

        function items() {
            return toArray(form.querySelectorAll('input[data-reset-item]'));
        }

        function syncBox(box, members) {
            var checked = members.filter(function (b) { return b.checked; }).length;
            box.checked = members.length > 0 && checked === members.length;
            box.indeterminate = checked > 0 && checked < members.length;
        }

        function refresh() {
            var list = items();
            if (all) syncBox(all, list);

            toArray(form.querySelectorAll('[data-check-group]')).forEach(function (box) {
                syncBox(box, list.filter(function (b) { return b.dataset.group === box.dataset.checkGroup; }));
            });

            if (counter) {
                var count = list.filter(function (b) { return b.checked; }).length;
                counter.textContent = count ? (counter.dataset.template || ':count').replace(':count', count) : '';
            }
        }

        form.addEventListener('change', function (event) {
            var target = event.target;

            if (target.matches('[data-check-all]')) {
                items().forEach(function (b) { b.checked = target.checked; });
            } else if (target.matches('[data-check-group]')) {
                items()
                    .filter(function (b) { return b.dataset.group === target.dataset.checkGroup; })
                    .forEach(function (b) { b.checked = target.checked; });
            }

            if (target.matches('[data-reset-item], [data-check-all], [data-check-group]')) {
                hideSummary(form);
            }
            refresh();
        });

        form.addEventListener('input', function (event) {
            if (event.target.classList.contains('is-invalid')) {
                event.target.classList.remove('is-invalid');
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            send(form);
        });

        refresh();
    }

    function send(form) {
        clearErrors(form);

        if (!form.querySelector('input[data-reset-item]:checked')) {
            showSummary(form, [msg('SelectFirst')]);
            return;
        }

        var button = form.querySelector('[data-reset-submit]');
        var label = button ? button.innerHTML : '';
        if (button) {
            button.disabled = true;
            button.textContent = msg('Sending');
        }

        function restore() {
            if (button) {
                button.disabled = false;
                button.innerHTML = label;
            }
        }

        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (csrf) headers['X-CSRF-TOKEN'] = csrf;

        fetch(form.action, { method: 'POST', body: new FormData(form), headers: headers, credentials: 'same-origin' })
            .then(function (res) {
                return res.json()
                    .catch(function () { return {}; })
                    .then(function (data) { return { status: res.status, data: data || {} }; });
            })
            .then(function (result) {
                if (result.status >= 200 && result.status < 300) {
                    // ข้อความสำเร็จอยู่ใน session flash แล้ว — รีโหลดให้ตัวเลขบนปุ่มอัปเดต
                    window.location.reload();
                    return;
                }

                restore();

                if (result.status === 422 && result.data.errors) {
                    showValidation(form, result.data.errors);
                } else if (result.status === 401 || result.status === 419) {
                    showSummary(form, [msg('SessionExpired')]);
                } else {
                    showSummary(form, [msg('Error')]);
                }
            })
            .catch(function () {
                restore();
                showSummary(form, [msg('Error')]);
            });
    }

    // ------------------------------------------------------------ error

    function clearErrors(form) {
        hideSummary(form);
        toArray(form.querySelectorAll('.is-invalid')).forEach(function (el) { el.classList.remove('is-invalid'); });
        toArray(form.querySelectorAll('[data-error-for]')).forEach(function (el) { el.textContent = ''; });
    }

    function hideSummary(form) {
        var box = form.querySelector('[data-reset-errors]');
        if (box) {
            box.classList.add('d-none');
            box.innerHTML = '';
        }
    }

    function showSummary(form, messages) {
        var box = form.querySelector('[data-reset-errors]');
        if (!box) return;

        box.innerHTML = '';
        messages.forEach(function (text) {
            var line = document.createElement('div');
            line.textContent = text;
            box.appendChild(line);
        });
        box.classList.remove('d-none');
        box.scrollIntoView({ block: 'nearest' });
    }

    function showValidation(form, errors) {
        var general = [];

        Object.keys(errors).forEach(function (key) {
            var name = key.split('.')[0];
            var text = [].concat(errors[key])[0];
            var field = form.querySelector('[name="' + name + '"]');
            var feedback = form.querySelector('[data-error-for="' + name + '"]');

            if (field && feedback) {
                field.classList.add('is-invalid');
                if (!feedback.textContent) feedback.textContent = text;
            } else if (general.indexOf(text) === -1) {
                general.push(text);
            }
        });

        if (general.length) {
            showSummary(form, general);
        } else {
            var first = form.querySelector('.is-invalid');
            if (first) first.focus();
        }
    }
})();
</script>
