<?php

namespace App\Http\Requests\admin\Course;

use App\Models\Coursemanage;
use App\Models\CourseOnline;
use App\Models\Grouptesting;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** เพิ่ม (POST) / แก้จำนวนข้อสอบที่แสดง (PUT) ของชุดข้อสอบในหลักสูตร */
class CoursemanageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'manage_row' => ['required', 'integer', 'min:1'],
        ];

        if ($this->isMethod('post')) {
            $rules['group_id'] = [
                'required', 'integer',
                Rule::exists(Grouptesting::class, 'group_id')
                    ->where('course_id', $this->courseId())
                    ->where('active', 'y'),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'group_id' => 'ชุดข้อสอบ',
            'manage_row' => 'จำนวนข้อสอบที่จะแสดง',
        ];
    }

    /** เดิม: manage_row ต้องไม่มากกว่าจำนวนข้อสอบในชุด (getCountcourse) */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $groupId = $this->input('group_id') ?? $this->manage()?->group_id;
            $available = Question::active()->where('group_id', $groupId)->count();

            if ((int) $this->input('manage_row') > $available) {
                $validator->errors()->add(
                    'manage_row',
                    "ไม่สามารถเพิ่มค่าได้ จำนวนข้อสอบที่จะแสดงมีมากกว่าข้อสอบ (ชุดนี้มี {$available} ข้อ)"
                );
            }
        });
    }

    private function courseId(): ?int
    {
        $course = $this->route('course');

        return $course instanceof CourseOnline ? $course->course_id : $this->manage()?->id;
    }

    private function manage(): ?Coursemanage
    {
        $manage = $this->route('manage');

        return $manage instanceof Coursemanage ? $manage : null;
    }
}
