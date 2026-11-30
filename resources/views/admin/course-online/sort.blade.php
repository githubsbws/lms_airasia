@extends('admin.course-online._layout')

@section('title', __('admin/course_online.lessons.title').': '.$course->course_title)

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [__('admin/course_online.lessons.title') => null]])
@endsection

@push('styles')
<style>
    #lesson-tree .lesson-list { list-style: none; margin: 0; padding: 0; }
    /* รายการย่อย: เยื้องเข้าไป และเว้นที่ว่างไว้ให้ลากบทอื่นมาวางเป็นบทย่อยได้ */
    #lesson-tree .lesson-list .lesson-list { margin-left: 2rem; min-height: 10px; padding-bottom: 4px; }
    #lesson-tree .lesson-handle {
        display: flex; align-items: center; gap: .5rem;
        margin: 4px 0; padding: .5rem .75rem;
        background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .375rem;
        cursor: move;
    }
    #lesson-tree .lesson-handle:hover { background: var(--bs-tertiary-bg); }
    #lesson-tree .sortable-ghost > .lesson-handle { background: var(--bs-primary-bg-subtle); border-style: dashed; }
</style>
@endpush

@section('content')
    <div class="d-flex justify-content-end gap-2 mb-3">
        <button type="button" id="save-order" class="btn btn-primary" @disabled(! $tree->has(0))>{{ __('admin/course_online.buttons.save') }}</button>
        <a href="{{ route('admin.course-online.index') }}" class="btn btn-secondary">{{ __('admin/course_online.buttons.back') }}</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('admin/course_online.lessons.all') }}</h3>
        </div>
        <div class="card-body" id="lesson-tree">
            @if ($tree->has(0))
                @include('admin.course-online._lesson-tree', ['parentId' => 0])
            @else
                <p class="text-muted text-center mb-0">{{ __('admin/course_online.lessons.empty') }}</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
{{-- เดิมใช้ jquery.nestable — AdminLTE v4 ไม่มี jQuery จึงใช้ SortableJS แบบซ้อนรายการแทน --}}
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
    (function () {
        const tree = document.getElementById('lesson-tree');
        const text = @json(['saved' => __('admin/course_online.lessons.saved'), 'failed' => __('admin/course_online.lessons.failed')]);

        // ลากได้ทั้งเรียงลำดับ และย้ายเข้า/ออกจากบทแม่ (ทุกรายการอยู่ group เดียวกัน)
        tree.querySelectorAll('.lesson-list').forEach(list => {
            Sortable.create(list, {
                group: 'lessons',
                handle: '.lesson-handle',
                animation: 150,
                fallbackOnBody: true,
                swapThreshold: 0.65,
                emptyInsertThreshold: 10,
            });
        });

        // แปลงเป็นรูปแบบเดียวกับ nestable('serialize') เดิม: [{id, children: [...]}, ...]
        function serialize(list) {
            return Array.from(list.children)
                .filter(li => li.classList.contains('lesson-item'))
                .map(li => {
                    const item = { id: Number(li.dataset.id) };
                    const childList = li.querySelector(':scope > .lesson-list');
                    const children = childList ? serialize(childList) : [];
                    if (children.length) {
                        item.children = children;
                    }
                    return item;
                });
        }

        const saveButton = document.getElementById('save-order');
        saveButton.addEventListener('click', function () {
            const root = tree.querySelector(':scope > .lesson-list');
            if (!root) {
                return;
            }
            saveButton.disabled = true;

            fetch(@json(route('admin.course-online.lessons.save-order', $course)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ items: serialize(root) }),
            })
                .then(response => response.ok ? response.json() : Promise.reject(response))
                .then(() => {
                    alert(text.saved);
                    location.reload();
                })
                .catch(() => {
                    alert(text.failed);
                    saveButton.disabled = false;
                });
        });
    })();
</script>
@endpush
