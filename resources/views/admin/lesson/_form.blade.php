{{--
    ฟอร์มเพิ่ม / แก้ไขบทเรียน (LS-05 ~ LS-10)
    ตัวแปร: $lesson, $courses, $existing (ไฟล์เดิมแยกตามชนิด), $kinds (LessonFileService::KINDS)
--}}
@php
    $label = fn (string $key) => \Illuminate\Support\Str::ucfirst(__('admin/lesson.attributes.'.$key));
    $required = '<span class="required-mark" title="required">*</span>';
    $typeKinds = \App\Services\LessonFileService::TYPE_KIND;
    $currentType = old('type', $lesson->type ?? 'vdo');
@endphp

<form method="POST" enctype="multipart/form-data" id="lesson-form"
      action="{{ $lesson->exists ? route('admin.lessons.update', $lesson) : route('admin.lessons.store') }}">
    @csrf
    @if ($lesson->exists)
        @method('PUT')
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <p class="small text-body-secondary">{!! __('admin/lesson.form.required_note', ['mark' => $required]) !!}</p>

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- LS-08 หลักสูตร --}}
            <div class="mb-3">
                <label for="course_id" class="form-label">{{ $label('course_id') }} {!! $required !!}</label>
                <select name="course_id" id="course_id" class="form-select @error('course_id') is-invalid @enderror">
                    <option value="">{{ __('admin/lesson.form.choose_course') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->course_id }}" @selected((int) old('course_id', $lesson->course_id) === (int) $course->course_id)>
                            {{ $course->course_title }} ({{ $course->isTms() ? 'TMS' : 'LMS' }})
                        </option>
                    @endforeach
                </select>
                @error('course_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="title" class="form-label">{{ $label('title') }} {!! $required !!}</label>
                <input type="text" name="title" id="title" maxlength="80" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $lesson->title) }}">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">{{ $label('description') }} {!! $required !!}</label>
                <textarea name="description" id="description" rows="3" maxlength="255"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $lesson->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="cate_percent" class="form-label">{{ $label('cate_percent') }} {!! $required !!}</label>
                    <div class="input-group has-validation">
                        <input type="number" name="cate_percent" id="cate_percent" min="0" max="100" step="any"
                               class="form-control @error('cate_percent') is-invalid @enderror"
                               value="{{ old('cate_percent', isset($lesson->cate_percent) ? (float) $lesson->cate_percent : null) }}">
                        <span class="input-group-text">{{ __('admin/lesson.form.percent') }}</span>
                        @error('cate_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cate_amount" class="form-label">{{ $label('cate_amount') }} {!! $required !!}</label>
                    <div class="input-group has-validation">
                        <input type="number" name="cate_amount" id="cate_amount" min="0" step="1"
                               class="form-control @error('cate_amount') is-invalid @enderror"
                               value="{{ old('cate_amount', $lesson->cate_amount) }}">
                        <span class="input-group-text">{{ __('admin/lesson.form.times') }}</span>
                        @error('cate_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="time_test" class="form-label">{{ $label('time_test') }} {!! $required !!}</label>
                    <div class="input-group has-validation">
                        <input type="number" name="time_test" id="time_test" min="0" step="1"
                               class="form-control @error('time_test') is-invalid @enderror"
                               value="{{ old('time_test', $lesson->time_test) }}">
                        <span class="input-group-text">{{ __('admin/lesson.form.minutes') }}</span>
                        @error('time_test')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="lesson-content" class="form-label">{{ $label('content') }}</label>
                <textarea name="content" id="lesson-content" rows="10" class="form-control tinymce @error('content') is-invalid @enderror">{{ old('content', $lesson->content) }}</textarea>
                @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="lesson-type" class="form-label">{{ $label('type') }} {!! $required !!}</label>
                    <select name="type" id="lesson-type" class="form-select @error('type') is-invalid @enderror">
                        @foreach (\App\Models\Lesson::TYPES as $type)
                            <option value="{{ $type }}" @selected($currentType === $type)>{{ __('admin/lesson.types.'.$type) }}</option>
                        @endforeach
                    </select>
                    @if ($lesson->exists)
                        <div class="form-text">{{ __('admin/lesson.form.type_hint') }}</div>
                    @endif
                    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <span class="form-label d-block">{{ $label('status') }}</span>
                    <input type="hidden" name="status" value="n">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="status" value="y" id="lesson-status"
                               @checked(old('status', $lesson->status ?? 'y') === 'y')>
                        <label class="form-check-label" for="lesson-status">{{ __('admin/lesson.form.status_on') }}</label>
                    </div>
                </div>
            </div>

            {{-- LS-10 รูปภาพ --}}
            <div class="mb-1">
                <label for="image" class="form-label">{{ $label('image') }}</label>
                @if ($lesson->imageUrl())
                    <div class="mb-2">
                        <img src="{{ $lesson->imageUrl('thumb') }}" alt="{{ __('admin/lesson.form.current_image') }}" class="img-thumbnail lesson-thumb">
                    </div>
                @endif
                <input type="file" name="image" id="image" accept=".jpg,.jpeg,.gif,.png,image/jpeg,image/gif,image/png"
                       class="form-control @error('image') is-invalid @enderror">
                <div class="form-text text-danger">{{ __('admin/lesson.form.image_hint') }}</div>
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    {{-- LS-12 ~ LS-19 ไฟล์บทเรียน --}}
    <div class="card mb-3" id="lesson-files">
        <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-paperclip"></i> {{ __('admin/lesson.form.files_section') }}</h3></div>
        <div class="card-body">
            @foreach ($typeKinds as $type => $kind)
                <div class="lesson-type-section" data-type="{{ $type }}" @if ($currentType !== $type) hidden @endif>
                    @include('admin.lesson._uploader', ['kind' => $kind, 'files' => $existing[$kind] ?? collect()])
                </div>
            @endforeach
            <hr>
            @include('admin.lesson._uploader', ['kind' => 'doc', 'files' => $existing['doc'] ?? collect()])
        </div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary" id="lesson-submit"
                data-label="{{ __('admin/lesson.buttons.save') }}"
                data-saving="{{ __('admin/lesson.buttons.saving') }}"
                data-uploading="{{ __('admin/lesson.buttons.uploading') }}">
            <i class="bi bi-check-lg"></i> <span>{{ __('admin/lesson.buttons.save') }}</span>
        </button>
        <a href="{{ $lesson->exists ? route('admin.lessons.show', $lesson) : route('admin.lessons.index') }}" class="btn btn-outline-secondary">{{ __('admin/lesson.buttons.cancel') }}</a>
    </div>
</form>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css">
@endpush

@push('scripts')
@php
    $jsText = [
        'wrongType' => __('admin/lesson.upload.wrong_type', ['name' => '__NAME__']),
        'tooLarge' => __('validation.max.file', ['attribute' => '__NAME__', 'max' => '__MAX__']),
        'tooLargeServer' => __('admin/lesson.upload.too_large_server'),
        'failed' => __('admin/lesson.upload.failed'),
        'done' => __('admin/lesson.upload.done'),
        'remove' => __('admin/lesson.upload.remove'),
        'oneScorm' => __('admin/lesson.upload.one_scorm'),
        'confirmDelete' => __('admin/lesson.confirm.delete_file'),
        'deleteFailed' => __('admin/lesson.messages.file_delete_failed'),
        'renameFailed' => __('admin/lesson.messages.file_rename_failed'),
        'leave' => __('admin/lesson.confirm.leave_uploading'),
        'converting' => __('admin/lesson.upload.converting'),
        'slides' => __('admin/lesson.upload.slides', ['count' => '__COUNT__']),
    ];
@endphp
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
(() => {
    const form = document.getElementById('lesson-form');
    const csrf = form.querySelector('input[name="_token"]').value;
    const submitBtn = document.getElementById('lesson-submit');
    const T = @json($jsText);
    const typeKinds = @json($typeKinds);

    // ---------- ช่องค้นหาหลักสูตร (Tom Select ถ้าโหลดได้ ไม่งั้นเป็น select ปกติ)
    if (window.TomSelect) {
        new TomSelect('#course_id', { create: false, allowEmptyOption: true, maxOptions: 1000 });
    }

    // ---------- TinyMCE (ถ้า layout โหลดไว้)
    if (window.tinymce && !tinymce.get('lesson-content')) {
        tinymce.init({
            selector: '#lesson-content', height: 400, menubar: false, license_key: 'gpl',
            plugins: 'lists link image table code',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | code',
        });
    }

    // ---------- LS-09 เปลี่ยนประเภทบทเรียน → แสดงช่องอัปโหลดของประเภทนั้น
    const typeSelect = document.getElementById('lesson-type');
    const syncType = () => {
        document.querySelectorAll('.lesson-type-section').forEach(section => {
            const active = section.dataset.type === typeSelect.value;
            section.hidden = !active;
            // ไฟล์ที่อัปโหลดไว้ในช่องที่ซ่อน จะไม่ถูกส่งไปบันทึก
            section.querySelectorAll('.uploader-tokens input').forEach(input => { input.disabled = !active; });
        });
    };
    typeSelect.addEventListener('change', syncType);

    // ---------- LS-12 อัปโหลดทีละไฟล์ + progress
    let pending = 0;
    const refreshSubmit = () => {
        submitBtn.disabled = pending > 0;
        submitBtn.querySelector('span').textContent = pending > 0 ? submitBtn.dataset.uploading : submitBtn.dataset.label;
    };
    const fmtSize = (bytes) => {
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        while (bytes >= 1024 && i < units.length - 1) { bytes /= 1024; i++; }
        return `${bytes.toFixed(i ? 1 : 0)} ${units[i]}`;
    };

    const addTokenInputs = (uploader, li, token, name) => {
        const box = uploader.querySelector('.uploader-tokens');
        const tokenInput = Object.assign(document.createElement('input'), { type: 'hidden', name: `uploads[${uploader.dataset.kind}][]`, value: token });
        const nameInput = Object.assign(document.createElement('input'), { type: 'hidden', name: `upload_names[${token}]`, value: name });
        box.append(tokenInput, nameInput);
        li._inputs = [tokenInput, nameInput];
        const section = uploader.closest('.lesson-type-section');
        if (section && section.hidden) li._inputs.forEach(i => { i.disabled = true; });
    };

    const queueItem = (uploader, name, size) => {
        const li = document.createElement('li');
        li.className = 'list-group-item';
        li.innerHTML = `<div class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark"></i>
                <span class="text-truncate flex-grow-1"></span>
                <small class="text-body-secondary text-nowrap"></small>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" title="${T.remove}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="progress mt-1"><div class="progress-bar" role="progressbar" style="width: 0%"></div></div>
            <div class="small mt-1 status"></div>`;
        li.querySelector('.text-truncate').textContent = name;
        li.querySelector('small').textContent = size ? fmtSize(size) : '';
        li.querySelector('button').addEventListener('click', () => {
            if (li._xhr) li._xhr.abort();
            (li._inputs || []).forEach(input => input.remove());
            li.remove();
        });
        uploader.querySelector('.uploader-queue').append(li);
        return li;
    };

    const markDone = (li) => {
        li.querySelector('.progress-bar').style.width = '100%';
        li.querySelector('.progress-bar').classList.add('bg-success');
        li.querySelector('.status').className = 'small mt-1 status text-success';
        li.querySelector('.status').textContent = T.done;
    };
    const markError = (li, message) => {
        li.querySelector('.progress-bar').classList.add('bg-danger');
        li.querySelector('.status').className = 'small mt-1 status text-danger';
        li.querySelector('.status').textContent = message;
    };

    const upload = (uploader, file) => {
        const extensions = JSON.parse(uploader.dataset.extensions);
        const maxKb = Number(uploader.dataset.maxKb);
        const li = queueItem(uploader, file.name, file.size);
        const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';

        if (!extensions.includes(ext)) return markError(li, T.wrongType.replace('__NAME__', file.name));
        if (file.size > maxKb * 1024) return markError(li, T.tooLarge.replace('__NAME__', file.name).replace('__MAX__', maxKb));

        const data = new FormData();
        data.append('file', file);
        const xhr = new XMLHttpRequest();
        li._xhr = xhr;
        pending++; refreshSubmit();

        xhr.open('POST', uploader.dataset.uploadUrl);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) li.querySelector('.progress-bar').style.width = `${Math.round(e.loaded / e.total * 100)}%`;
        });
        xhr.addEventListener('loadend', () => {
            pending--; refreshSubmit();
            li._xhr = null;
            if (xhr.status === 0) return; // ยกเลิก
            let body = {};
            try { body = JSON.parse(xhr.responseText); } catch (e) {}
            if (xhr.status === 201 && body.token) {
                addTokenInputs(uploader, li, body.token, body.name);
                markDone(li);
            } else if (xhr.status === 413) {
                markError(li, T.tooLargeServer);
            } else {
                markError(li, (body.errors && body.errors.file && body.errors.file[0]) || body.message || T.failed);
            }
        });
        xhr.send(data);
    };

    document.querySelectorAll('.lesson-uploader').forEach(uploader => {
        const input = uploader.querySelector('.uploader-input');
        const single = uploader.dataset.multiple === '0';

        input.addEventListener('change', () => {
            const files = [...input.files];
            if (single) {
                const queue = uploader.querySelector('.uploader-queue');
                if (files.length > 1) alert(T.oneScorm);
                queue.querySelectorAll('li button').forEach(btn => btn.click()); // แทนที่ไฟล์เดิมในคิว
                if (files[0]) upload(uploader, files[0]);
            } else {
                files.forEach(file => upload(uploader, file));
            }
            input.value = '';
        });

        // ไฟล์ที่อัปโหลดแล้วก่อนบันทึกไม่ผ่าน (กลับมาจาก validation error)
        uploader.querySelectorAll('.uploader-queue li[data-token]').forEach(li => {
            li._inputs = [...uploader.querySelectorAll(`.uploader-tokens input[data-token="${li.dataset.token}"]`)];
            li.querySelector('button').addEventListener('click', () => { li._inputs.forEach(i => i.remove()); li.remove(); });
        });
    });

    syncType();

    form.addEventListener('submit', (event) => {
        if (pending > 0) { event.preventDefault(); return; }
        if (window.tinymce) tinymce.triggerSave();
        setTimeout(() => { submitBtn.disabled = true; submitBtn.querySelector('span').textContent = submitBtn.dataset.saving; }, 0);
    });
    window.addEventListener('beforeunload', (event) => {
        if (pending > 0) { event.preventDefault(); event.returnValue = T.leave; }
    });

    // ---------- ไฟล์เดิม: LS-18 เปลี่ยนชื่อ / LS-19 ลบ / LS-15 แปลงสไลด์ใหม่
    const api = (url, method, body) => fetch(url, {
        method,
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: body ? JSON.stringify(body) : undefined,
    }).then(async (res) => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error((data.errors && Object.values(data.errors)[0][0]) || data.message || res.statusText);
        return data;
    });

    document.querySelectorAll('[data-file-row]').forEach(row => {
        const nameEl = row.querySelector('.file-name');
        const input = row.querySelector('.rename-input');
        const renameBtn = row.querySelector('[data-action="rename"]');

        const finishRename = (save) => {
            if (input.classList.contains('d-none')) return;
            const value = input.value.trim();
            input.classList.add('d-none');
            nameEl.classList.remove('d-none');
            renameBtn.classList.remove('d-none');
            if (!save || value === '' || value === nameEl.textContent) return;
            api(row.dataset.renameUrl, 'PATCH', { name: value })
                .then(data => { nameEl.textContent = data.name; row.querySelector('.not-renamed')?.remove(); })
                .catch(err => alert(`${T.renameFailed}: ${err.message}`));
        };

        renameBtn?.addEventListener('click', () => {
            input.value = nameEl.textContent;
            nameEl.classList.add('d-none');
            renameBtn.classList.add('d-none');
            input.classList.remove('d-none');
            input.focus();
            input.select();
        });
        input?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); finishRename(true); }
            if (e.key === 'Escape') { e.preventDefault(); finishRename(false); }
        });
        input?.addEventListener('blur', () => finishRename(true));

        row.querySelector('[data-action="delete"]')?.addEventListener('click', () => {
            if (!confirm(T.confirmDelete)) return;
            api(row.dataset.deleteUrl, 'DELETE')
                .then(() => {
                    const list = row.parentElement;
                    row.remove();
                    if (!list.querySelector('[data-file-row]')) list.querySelector('.no-files')?.classList.remove('d-none');
                })
                .catch(err => alert(`${T.deleteFailed}: ${err.message}`));
        });

        const slidesBtn = row.querySelector('[data-action="slides"]');
        slidesBtn?.addEventListener('click', () => {
            const label = slidesBtn.textContent;
            slidesBtn.disabled = true;
            slidesBtn.textContent = T.converting;
            api(row.dataset.slidesUrl, 'POST')
                .then(data => {
                    if (!data.queued) row.querySelector('.slide-count').textContent = T.slides.replace('__COUNT__', data.count);
                    alert(data.message);
                })
                .catch(err => alert(err.message))
                .finally(() => { slidesBtn.disabled = false; slidesBtn.textContent = label; });
        });
    });
})();
</script>
@endpush
