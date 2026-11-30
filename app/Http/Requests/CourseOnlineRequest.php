<?php

namespace App\Http\Requests\admin\Course;

use App\Models\Category;
use App\Models\CourseOnline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseOnlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // สิทธิ์ตรวจที่ middleware ensureIsAdmin แล้ว
    }

    public function rules(): array
    {
        $rules = [
            'course_title' => ['required', 'string', 'max:255'],
            'course_short_title' => ['required', 'string'],
            'course_detail' => ['nullable', 'string'],
            'course_refer' => ['nullable', Rule::in(['y', 'n'])],
            'course_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ];

        // ภาษาอื่น: ค่ากลางล็อกตามหลักสูตรหลัก ไม่รับจากฟอร์ม
        if ($this->isTranslation()) {
            return $rules;
        }

        $course = $this->route('course');
        $currentCateId = $course instanceof CourseOnline ? (int) $course->cate_id : null;

        return $rules + [
            'cate_id' => [
                'required', 'integer',
                Rule::in([CourseOnline::allowedCategoryId($currentCateId)]),
                Rule::exists(Category::class, 'cate_id')->where('active', 'y'),
            ],
            'course_date_start' => ['required', 'date'],
            'course_date_end' => ['required', 'date', 'after_or_equal:course_date_start'],
            // ตอนแก้ไข ระบบคำนวณจากวันเริ่ม–สิ้นสุดให้เอง (เหมือนเดิม)
            'course_day_learn' => [$course ? 'nullable' : 'required', 'numeric', 'min:0'],
            'percen_test' => ['required', 'numeric', 'between:0,100'],
            'cate_amount' => ['required', 'integer', 'min:0'],
            'time_test' => ['required', 'integer', 'min:0'],
            'recommend' => ['nullable', Rule::in(['y', 'n'])],
        ];
    }

    public function attributes(): array
    {
        return CourseOnline::LABELS;
    }

    public function isTranslation(): bool
    {
        $course = $this->route('course');

        if ($course instanceof CourseOnline) {
            return (int) $course->parent_id !== 0;
        }

        return $this->integer('lang_id', CourseOnline::DEFAULT_LANG) !== CourseOnline::DEFAULT_LANG;
    }
}
