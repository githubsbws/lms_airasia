<?php

namespace App\Http\Requests\admin\Reset;

use Illuminate\Validation\Validator;

/**
 * ฟอร์ม Reset การสอบวัดผล — courses[] = course_id
 */
class ResetExamRequest extends ResetRequest
{
    public function rules(): array
    {
        return $this->commonRules() + [
            'courses' => ['required', 'array', 'min:1', 'max:500'],
            'courses.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'courses.required' => __('admin/reset.validation.select_courses'),
            'courses.min' => __('admin/reset.validation.select_courses'),
            'courses.*.integer' => __('admin/reset.validation.invalid_courses'),
            'courses.*.min' => __('admin/reset.validation.invalid_courses'),
            'courses.*.distinct' => __('admin/reset.validation.invalid_courses'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['courses', 'courses.*', 'course_id'])) {
                    return;
                }

                $courseId = $this->filled('course_id') ? (int) $this->input('course_id') : null;
                $allowed = array_flip($this->resetData()->examOptionIds($this->targetUserId(), $courseId));

                foreach ((array) $this->input('courses') as $id) {
                    if (! isset($allowed[(int) $id])) {
                        $validator->errors()->add('courses', __('admin/reset.validation.stale_courses'));

                        return;
                    }
                }
            },
        ];
    }

    /** @return int[] */
    public function courseIds(): array
    {
        return array_map('intval', array_values($this->validated('courses')));
    }
}
