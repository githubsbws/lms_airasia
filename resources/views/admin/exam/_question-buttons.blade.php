{{--
    EX-03 / EX-10: ปุ่มไปหน้าข้อสอบในชุด (Yii: question/import, question/create, question/index
    และ coursequestion/...) — ระบบข้อสอบยังไม่ได้ย้ายมา ปุ่มจึงเป็นสีเทาจนกว่าจะมี route ชื่อ
      admin.lesson-exams.questions.import | create | index   (รับพารามิเตอร์ชุดข้อสอบ)
      admin.course-exams.questions.import | create | index
    พอเพิ่ม route เหล่านี้แล้ว ปุ่มจะลิงก์ให้เองโดยไม่ต้องแก้ไฟล์นี้
--}}
@php
    $base = "admin.$kind-exams.questions.";
    $buttons = [
        ['import', 'import', 'bi-file-earmark-excel', 'btn-outline-success'],
        ['create', 'create', 'bi-plus-lg', 'btn-outline-primary'],
        ['index', 'manage', 'bi-list-check', 'btn-outline-primary'],
    ];
@endphp
<div class="btn-group btn-group-sm" role="group" aria-label="{{ __('admin/exam.columns.question_tools') }}">
    @foreach ($buttons as [$route, $label, $icon, $style])
        @if (Route::has($base.$route))
            <a href="{{ route($base.$route, $group) }}" class="btn {{ $style }}">
                <i class="bi {{ $icon }}"></i> {{ __("admin/exam.questions.$label") }}
            </a>
        @else
            <button type="button" class="btn {{ $style }}" disabled>
                <i class="bi {{ $icon }}"></i> {{ __("admin/exam.questions.$label") }}
            </button>
        @endif
    @endforeach
</div>
