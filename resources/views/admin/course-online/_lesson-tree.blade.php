{{--
    แทน widget ZTreeViewLesson เดิม: $tree = บทเรียน groupBy(sequence_id)
    ทุกบทมี <ol class="lesson-list"> ของตัวเองเสมอ (ว่างได้) เพื่อให้ลากบทอื่นมาวางเป็นบทย่อยได้
--}}
<ol class="lesson-list">
    @foreach ($tree->get($parentId, []) as $lesson)
        <li class="lesson-item" data-id="{{ $lesson->id }}">
            <div class="lesson-handle"><i class="bi bi-grip-vertical text-muted"></i> {{ $lesson->title }}</div>
            @if ($tree->has($lesson->id))
                @include('admin.course-online._lesson-tree', ['parentId' => $lesson->id])
            @else
                <ol class="lesson-list"></ol>
            @endif
        </li>
    @endforeach
</ol>
