<?php

namespace App\Http\Requests\admin\Exam;

use App\Models\CourseOnline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * ฟอร์มชุดข้อสอบหลักสูตร (EX-11, EX-12)
 */
class CourseExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // สิทธิ์ตรวจที่ middleware auth + ensureIsAdmin แล้ว
    }

    /** หลักสูตรที่เลือกได้: active และไม่ใช่แถวภาษาอื่น (ใช้ทั้งตัวเลือกในฟอร์มและการตรวจค่า) */
    public static function coursesQuery(): Builder
    {
        return CourseOnline::query()->active()->roots();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'group_title' => trim((string) $this->input('group_title', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer'],
            'group_title' => ['required', 'string', 'max:250'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('course_id')) {
                    return;
                }
                if (! static::coursesQuery()->whereKey($this->integer('course_id'))->exists()) {
                    $validator->errors()->add(
                        'course_id',
                        __('validation.exists', ['attribute' => $this->attributes()['course_id']])
                    );
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'course_id' => __('admin/exam.attributes.course_id'),
            'group_title' => __('admin/exam.attributes.group_title'),
        ];
    }
}
