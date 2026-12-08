<?php

namespace App\Http\Requests\admin\Reset;

use Illuminate\Validation\Validator;

/**
 * ฟอร์ม Reset การเรียน — lessons[] = "course_id:lesson_id"
 */
class ResetLearnRequest extends ResetRequest
{
    public function rules(): array
    {
        return $this->commonRules() + [
            'lessons' => ['required', 'array', 'min:1', 'max:1000'],
            'lessons.*' => ['required', 'string', 'distinct', 'regex:/^\d{1,9}:\d{1,9}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'lessons.required' => __('admin/reset.validation.select_lessons'),
            'lessons.min' => __('admin/reset.validation.select_lessons'),
            'lessons.*.regex' => __('admin/reset.validation.invalid_lessons'),
            'lessons.*.distinct' => __('admin/reset.validation.invalid_lessons'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['lessons', 'lessons.*', 'course_id'])) {
                    return;
                }

                // ต้องเป็นบทเรียนที่ผู้เรียนคนนี้มีข้อมูลให้ Reset จริง (และอยู่ในรายวิชาที่จำกัดไว้ถ้ามี)
                $courseId = $this->filled('course_id') ? (int) $this->input('course_id') : null;
                $allowed = array_flip($this->resetData()->learnOptionKeys($this->targetUserId(), $courseId));

                foreach ((array) $this->input('lessons') as $key) {
                    if (! isset($allowed[$key])) {
                        $validator->errors()->add('lessons', __('admin/reset.validation.stale_lessons'));

                        return;
                    }
                }
            },
        ];
    }

    /** @return array<int, array{0:int,1:int}> [[course_id, lesson_id], ...] */
    public function lessonPairs(): array
    {
        return array_map(
            fn (string $key) => array_map('intval', explode(':', $key, 2)),
            array_values($this->validated('lessons'))
        );
    }
}
